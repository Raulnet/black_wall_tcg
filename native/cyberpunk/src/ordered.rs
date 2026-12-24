//! Un JSON qui garde l'ordre de ses clefs — le tableau associatif du PHP —, là où `serde_json::Value` les trie : l'attendu
//! d'un scénario s'y relit, et le pas d'un rang ([`crate::step`]) s'y bâtit et s'y masque, dans l'ordre où le PHP les
//! écrit.

use std::fmt;

use serde::de::{MapAccess, SeqAccess, Visitor};
use serde::ser::{SerializeMap, SerializeSeq};
use serde::{Deserialize, Deserializer, Serialize, Serializer};

#[derive(Debug, Clone, PartialEq)]
pub enum Ordered {
    Null,
    Bool(bool),
    Integer(i64),
    Text(String),
    List(Vec<Ordered>),
    Object(Vec<(String, Ordered)>),
}

impl Ordered {
    /// Ce que `value` écrit, relu en arbre : le `toArray()` d'une valeur que le moteur sait déjà écrire.
    pub fn of<T: Serialize + ?Sized>(value: &T) -> Ordered {
        let written = serde_json::to_string(value).expect("une valeur du moteur s'écrit toujours");
        serde_json::from_str(&written).expect("ce que `serde` vient d'écrire se relit")
    }

    pub fn object<const N: usize>(entries: [(&str, Ordered); N]) -> Ordered {
        Ordered::Object(entries.map(|(key, value)| (key.to_owned(), value)).into())
    }

    /// `$object[$key] = $value` : la valeur remplacée à sa place, ou la clef ajoutée à la fin.
    pub fn set(&mut self, key: &str, value: impl Into<Ordered>) {
        let Ordered::Object(entries) = self else {
            return;
        };
        match entries.iter_mut().find(|(name, _)| name == key) {
            Some((_, slot)) => *slot = value.into(),
            None => entries.push((key.to_owned(), value.into())),
        }
    }

    /// `unset($object[$key])`.
    pub fn unset(&mut self, key: &str) {
        if let Ordered::Object(entries) = self {
            entries.retain(|(name, _)| name != key);
        }
    }

    pub fn get_mut(&mut self, key: &str) -> Option<&mut Ordered> {
        match self {
            Ordered::Object(entries) => entries.iter_mut().find(|(name, _)| name == key).map(|(_, value)| value),
            _ => None,
        }
    }

    pub fn get(&self, key: &str) -> Option<&Ordered> {
        match self {
            Ordered::Object(entries) => entries.iter().find(|(name, _)| name == key).map(|(_, value)| value),
            _ => None,
        }
    }

    pub fn text(&self) -> Option<&str> {
        match self {
            Ordered::Text(text) => Some(text),
            _ => None,
        }
    }
}

impl From<bool> for Ordered {
    fn from(value: bool) -> Ordered {
        Ordered::Bool(value)
    }
}

impl From<i64> for Ordered {
    fn from(value: i64) -> Ordered {
        Ordered::Integer(value)
    }
}

impl From<&str> for Ordered {
    fn from(value: &str) -> Ordered {
        Ordered::Text(value.to_owned())
    }
}

impl From<String> for Ordered {
    fn from(value: String) -> Ordered {
        Ordered::Text(value)
    }
}

impl<T: Into<Ordered>> From<Option<T>> for Ordered {
    fn from(value: Option<T>) -> Ordered {
        value.map_or(Ordered::Null, Into::into)
    }
}

impl<T: Into<Ordered>> From<Vec<T>> for Ordered {
    fn from(values: Vec<T>) -> Ordered {
        Ordered::List(values.into_iter().map(Into::into).collect())
    }
}

impl Serialize for Ordered {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        match self {
            Ordered::Null => serializer.serialize_unit(),
            Ordered::Bool(value) => serializer.serialize_bool(*value),
            Ordered::Integer(value) => serializer.serialize_i64(*value),
            Ordered::Text(value) => serializer.serialize_str(value),
            Ordered::List(values) => {
                let mut list = serializer.serialize_seq(Some(values.len()))?;
                for value in values {
                    list.serialize_element(value)?;
                }
                list.end()
            }
            Ordered::Object(entries) => {
                let mut object = serializer.serialize_map(Some(entries.len()))?;
                for (key, value) in entries {
                    object.serialize_entry(key, value)?;
                }
                object.end()
            }
        }
    }
}

struct Reading;

impl<'de> Visitor<'de> for Reading {
    type Value = Ordered;

    fn expecting(&self, formatter: &mut fmt::Formatter) -> fmt::Result {
        formatter.write_str("une valeur JSON sans nombre à virgule")
    }

    fn visit_unit<E>(self) -> Result<Ordered, E> {
        Ok(Ordered::Null)
    }

    fn visit_bool<E>(self, value: bool) -> Result<Ordered, E> {
        Ok(Ordered::Bool(value))
    }

    fn visit_i64<E>(self, value: i64) -> Result<Ordered, E> {
        Ok(Ordered::Integer(value))
    }

    fn visit_u64<E: serde::de::Error>(self, value: u64) -> Result<Ordered, E> {
        i64::try_from(value).map(Ordered::Integer).map_err(E::custom)
    }

    fn visit_str<E>(self, value: &str) -> Result<Ordered, E> {
        Ok(Ordered::Text(value.to_owned()))
    }

    fn visit_seq<A: SeqAccess<'de>>(self, mut list: A) -> Result<Ordered, A::Error> {
        let mut values = Vec::new();
        while let Some(value) = list.next_element()? {
            values.push(value);
        }

        Ok(Ordered::List(values))
    }

    fn visit_map<A: MapAccess<'de>>(self, mut object: A) -> Result<Ordered, A::Error> {
        let mut entries = Vec::new();
        while let Some(entry) = object.next_entry()? {
            entries.push(entry);
        }

        Ok(Ordered::Object(entries))
    }
}

impl<'de> Deserialize<'de> for Ordered {
    fn deserialize<D: Deserializer<'de>>(deserializer: D) -> Result<Ordered, D::Error> {
        deserializer.deserialize_any(Reading)
    }
}
