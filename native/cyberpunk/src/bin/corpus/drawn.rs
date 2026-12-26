//! La preuve d'un monde tiré (cyberpunk E15/2.1) contre l'état dont son entrée est lue. Jouée par `world-corpus` sur le
//! corpus, et par `tests/search_world.rs`.
//!
//! <a id="ce-qui-est-tenu"></a>
//! Un monde tient quand :
//!
//! - ses cartes sont celles des deux listes, chacune une fois, et il ne rompt aucun invariant du moteur ;
//! - il se relit au contrat d'état, et **ne diffère de la vraie partie que par ce qui est caché** : les deux états écrits,
//!   la graine et les compteurs retirés, chaque carte cachée remplacée par sa place, sont le même octet pour octet. Un
//!   champ public que l'entrée oublierait se voit ici ;
//! - relu du même siège, il redonne la même entrée, l'offre recalculée dans le monde comprise ;
//! - la demande ouverte y a une offre, à quelque siège qu'elle soit faite.

use std::collections::{HashMap, HashSet};

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::deck::GameDeck;
use engine_cyberpunk::invariants;
use engine_cyberpunk::referee::Referee;
use engine_cyberpunk::search::{SearchInput, World, Worlds};
use engine_cyberpunk::setup;
use engine_cyberpunk::state::{self, CURRENT, GameState};
use engine_cyberpunk::view::{HiddenCards, Reading};
use serde_json::Value;

/// Un état lu par un siège, dont on tire des mondes.
pub struct Drawn<'a> {
    pub book: &'a CardBook,
    pub decks: [&'a GameDeck<'a>; 2],
    pub state: &'a GameState,
    pub viewer: i64,
}

impl Drawn<'_> {
    /// `count` mondes de cette graine, chacun tenu à [ce qu'il doit](self#ce-qui-est-tenu).
    pub fn worlds(&self, seed: i64, count: usize) -> Result<Vec<World>, String> {
        let origin = setup::origin(self.decks[0], self.decks[1], None);
        self.read(self.state, |input| {
            let truth = veiled(self.state, input, self.book)?;
            let written = input.write();
            let mut worlds = Worlds::of(input, seed);
            let mut drawn = Vec::with_capacity(count);
            for _ in 0..count {
                let world = worlds.draw().map_err(|guard| guard.to_string())?;
                let mut broken = invariants::violations(&world.state);
                broken.extend(invariants::conservation(&origin, &world.state));
                if !broken.is_empty() {
                    return Err(invariants::messages(&broken).join(" ; "));
                }
                self.read(&world.state, |again| {
                    if veiled(&world.state, again, self.book)? != truth {
                        return Err("un monde diffère par plus que ce qui est caché".to_owned());
                    }
                    if again.write() != written {
                        return Err("un monde relu donne une autre entrée".to_owned());
                    }
                    Ok(())
                })?;
                drawn.push(world);
            }

            Ok(drawn)
        })
    }

    /// Combien de fois chaque carte non vue tombe à chaque place, sur `count` mondes : la plus rare et la plus fréquente
    /// des cases, chacune en part de ce qu'un tirage uniforme en attend.
    pub fn spread(&self, seed: i64, count: usize) -> Result<Option<(f64, f64)>, String> {
        self.read(self.state, |input| {
            let mut fallen: HashMap<(String, String), usize> = HashMap::new();
            let mut worlds = Worlds::of(input, seed);
            for _ in 0..count {
                let world = worlds.draw().map_err(|guard| guard.to_string())?.state;
                let hidden = HiddenCards::of(&world, self.viewer, self.book).map_err(|guard| guard.to_string())?;
                for card in cards(&world).filter(|id| hidden.hides(id)) {
                    *fallen
                        .entry((hidden.name(card).to_owned(), card.to_owned()))
                        .or_default() += 1;
                }
            }
            let mut bounds: Option<(f64, f64)> = None;
            for pool in [0, 1].iter().flat_map(|owner| {
                let unseen = input.unseen(*owner);
                [&unseen.legends, &unseen.main]
            }) {
                for (place, card) in pool
                    .places
                    .iter()
                    .flat_map(|place| pool.cards.iter().map(move |card| (place, card)))
                {
                    let times = fallen.get(&(place.name.clone(), card.id.clone())).copied().unwrap_or(0);
                    let share = times as f64 * pool.cards.len() as f64 / count as f64;
                    let (least, most) = bounds.unwrap_or((share, share));
                    bounds = Some((least.min(share), most.max(share)));
                }
            }

            Ok(bounds)
        })
    }

    /// L'entrée du siège, l'offre recalculée de l'état donné : une demande sans option y échoue.
    fn read<T>(&self, state: &GameState, read: impl FnOnce(&SearchInput) -> Result<T, String>) -> Result<T, String> {
        let offer = Referee::new(Chance::Seeded)
            .offer(state)
            .map_err(|guard| guard.to_string())?;
        let reading =
            Reading::of(state, self.book, Some(self.viewer), offer.as_ref()).map_err(|guard| guard.to_string())?;

        read(&SearchInput::of(&reading, self.decks).map_err(|guard| guard.to_string())?)
    }
}

/// L'identité de chaque carte des zones.
fn cards(state: &GameState) -> impl Iterator<Item = &str> {
    let zones = state.seats.iter().map(|seat| &seat.zones);
    let cards = zones.flat_map(|zones| {
        [
            &zones.hand,
            &zones.deck,
            &zones.field,
            &zones.legends,
            &zones.eddies,
            &zones.trash,
            &zones.removed,
        ]
    });

    cards.flatten().map(|card| card.id.as_str())
}

/// L'état écrit sans ce que l'entrée ne dit pas : la graine, les compteurs, l'identité et le slug de chaque carte cachée que
/// `input` ne dit pas, et les premières fois passées d'une pièce cachée.
fn veiled(state: &GameState, input: &SearchInput, book: &CardBook) -> Result<String, String> {
    let written = state::write(state);
    if state::read(CURRENT, &written).map_err(|refusal| refusal.to_string())? != *state {
        return Err("un état ne se relit pas tel qu'il est".to_owned());
    }
    let hidden = HiddenCards::of(state, input.viewer(), book).map_err(|guard| guard.to_string())?;
    let known = [0, 1].map(|owner| input.unseen(owner).known.iter().map(|one| one.card.id.as_str()));
    let known: HashSet<&str> = known.into_iter().flatten().collect();
    let untold = |id: &str| hidden.hides(id) && !known.contains(id);
    let mut value: Value = serde_json::from_str(&written).map_err(|error| error.to_string())?;
    value["seed"].take();
    value["randomDraws"].take();
    let marks = value["effects"]["oncePerTurn"].as_array_mut().ok_or("des marques")?;
    marks.retain(|mark| !mark["about"].as_str().is_some_and(untold));
    veil(&mut value, &hidden, &untold);

    Ok(value.to_string())
}

fn veil(value: &mut Value, hidden: &HiddenCards, untold: &impl Fn(&str) -> bool) {
    match value {
        Value::String(text) if untold(text) => *text = hidden.name(text).to_owned(),
        Value::Array(list) => list.iter_mut().for_each(|one| veil(one, hidden, untold)),
        Value::Object(object) => {
            if object.get("id").and_then(Value::as_str).is_some_and(untold)
                && let Some(card) = object.get_mut("card")
            {
                card.take();
            }
            object.values_mut().for_each(|one| veil(one, hidden, untold));
        }
        _ => {}
    }
}
