//! L'arbre de la recherche (cyberpunk E15/2.2), un seul pour tous les mondes tirés (ADR 0913).
//!
//! Un nœud est un point où un siège répond, atteint par les mêmes réponses ; une arête, une action qu'un monde au moins y a
//! offerte, nommée par [sa clef](super::key#la-clef), avec ce que ses tirages ont donné AU SIÈGE QUI RÉPOND. Deux tirages au
//! même nœud peuvent donc y trouver d'autres cartes et d'autres dés : seules comptent les actions légales dans le leur.
//!
//! <a id="la-descente"></a>
//! **La descente**, parmi les actions légales dans ce monde :
//!
//! 1. une seule : elle est suivie et la descente continue, rien n'a été choisi ;
//! 2. au moins une jamais essayée : l'une d'elles est tirée au hasard, son nœud est créé, et l'arbre s'arrête là — un tirage
//!    développe une action à choisir, une seule ;
//! 3. sinon la meilleure par UCB1, la première de l'offre à égalité.
//!
//! Aucune action connue n'est légale dans ce monde : c'est le cas 2, ou le cas 1.
//!
//! <a id="ucb1"></a>
//! **UCB1** : `moyenne + c · √(ln n / essais)`, une nulle valant une demi-victoire. `n` compte les passages au nœud où l'action
//! était légale, et non tous les passages : une action rarement offerte ne passe pas pour négligée. Au départ toutes le sont
//! toujours, et `n` y est le nombre de tirages, l'UCB1 d'origine.

use std::collections::{HashMap, HashSet};

use crate::chance::Randomizer;
use crate::policy::random_place;

/// Le nœud de la demande de départ.
pub(super) const ROOT: usize = 0;

/// Ce que des tirages ont donné à un siège.
#[derive(Debug, Clone, Copy, Default, PartialEq, Eq)]
pub struct Count {
    pub wins: u32,
    pub draws: u32,
    pub losses: u32,
}

impl Count {
    /// Combien de tirages.
    pub fn playouts(&self) -> u32 {
        self.wins + self.draws + self.losses
    }

    /// `winner` : le siège gagnant, `None` pour une nulle.
    fn add(&mut self, seat: i64, winner: Option<i64>) {
        match winner {
            None => self.draws += 1,
            Some(winner) if winner == seat => self.wins += 1,
            Some(_) => self.losses += 1,
        }
    }

    fn upper_bound(&self, available: u32, exploration: f64) -> f64 {
        let playouts = f64::from(self.playouts());
        let mean = (f64::from(self.wins) + f64::from(self.draws) / 2.0) / playouts;

        mean + exploration * (f64::from(available).ln() / playouts).sqrt()
    }
}

#[derive(Default)]
struct Edge {
    count: Count,
    /// Les passages à son nœud où elle était légale.
    available: u32,
    child: Option<usize>,
}

#[derive(Default)]
struct Node {
    edges: Vec<Edge>,
    /// La place de chaque arête par sa clef : une table qui se consulte et ne se parcourt jamais.
    places: HashMap<String, usize>,
}

/// Une arête suivie, et le siège qui y a répondu.
pub(super) struct Followed {
    node: usize,
    edge: usize,
    seat: i64,
}

/// Où la descente va d'un nœud.
pub(super) struct Descent {
    /// La place de l'action dans l'offre.
    pub action: usize,
    pub followed: Followed,
    /// Le nœud suivant ; `None` quand le tirage sort de l'arbre.
    pub next: Option<usize>,
}

pub(super) struct Tree {
    nodes: Vec<Node>,
    exploration: f64,
}

impl Tree {
    pub fn new(exploration: f64) -> Tree {
        Tree {
            nodes: vec![Node::default()],
            exploration,
        }
    }

    /// [La descente](self#la-descente) d'un pas. `keys` : la clef de chaque action de l'offre faite à `seat` dans ce monde ;
    /// deux actions de même clef n'en font qu'une, la première.
    pub fn descend(
        &mut self,
        node: usize,
        seat: i64,
        keys: Vec<String>,
        chance: &mut Randomizer,
    ) -> Result<Descent, &'static str> {
        let legal = self.legal(node, keys);
        let untried: Vec<(usize, usize)> = legal
            .iter()
            .copied()
            .filter(|(_, edge)| self.nodes[node].edges[*edge].child.is_none())
            .collect();
        let ((action, edge), leaves) = match (legal.as_slice(), untried.as_slice()) {
            ([only], _) => (*only, false),
            (_, []) => (self.best(node, &legal), false),
            (_, untried) => (untried[random_place(untried.len(), chance)?], true),
        };
        let child = match self.nodes[node].edges[edge].child {
            Some(child) => child,
            None => {
                self.nodes.push(Node::default());
                let child = self.nodes.len() - 1;
                self.nodes[node].edges[edge].child = Some(child);
                child
            }
        };

        Ok(Descent {
            action,
            followed: Followed { node, edge, seat },
            next: (!leaves).then_some(child),
        })
    }

    /// Les actions légales, chacune sa place dans l'offre et son arête, un passage de plus compté à chacune.
    fn legal(&mut self, node: usize, keys: Vec<String>) -> Vec<(usize, usize)> {
        let Node { edges, places } = &mut self.nodes[node];
        let mut met = HashSet::with_capacity(keys.len());
        let mut legal = Vec::with_capacity(keys.len());
        for (action, key) in keys.into_iter().enumerate() {
            let edge = *places.entry(key).or_insert_with(|| {
                edges.push(Edge::default());
                edges.len() - 1
            });
            if met.insert(edge) {
                edges[edge].available += 1;
                legal.push((action, edge));
            }
        }

        legal
    }

    /// La meilleure par [UCB1](self#ucb1), toutes déjà essayées ; la première à égalité.
    fn best(&self, node: usize, legal: &[(usize, usize)]) -> (usize, usize) {
        let bound = |(_, edge): &(usize, usize)| {
            let edge = &self.nodes[node].edges[*edge];
            edge.count.upper_bound(edge.available, self.exploration)
        };
        let first = legal[0];
        let (best, _) = legal[1..].iter().fold((first, bound(&first)), |(best, most), one| {
            let bound = bound(one);
            if bound > most { (*one, bound) } else { (best, most) }
        });

        best
    }

    /// Le résultat d'un tirage remonte ses arêtes, compté pour le siège de chacune.
    pub fn record(&mut self, path: &[Followed], winner: Option<i64>) {
        for Followed { node, edge, seat } in path {
            self.nodes[*node].edges[*edge].count.add(*seat, winner);
        }
    }

    /// Ce qu'a donné l'action de départ de cette clef.
    pub fn root(&self, key: &str) -> Count {
        let Node { edges, places } = &self.nodes[ROOT];

        places.get(key).map_or_else(Count::default, |edge| edges[*edge].count)
    }
}

#[cfg(test)]
mod tests {
    use super::*;
    use crate::chance::Xoshiro256StarStar;

    fn chance() -> Randomizer {
        Randomizer::new(Xoshiro256StarStar::from_seed([7; 32]))
    }

    fn keys(keys: &[&str]) -> Vec<String> {
        keys.iter().map(|key| (*key).to_owned()).collect()
    }

    /// Un pas depuis le départ, gagné ou perdu par le siège 0.
    fn step(tree: &mut Tree, offered: &[&str], winner: i64) -> usize {
        let one = tree.descend(ROOT, 0, keys(offered), &mut chance()).unwrap();
        tree.record(&[one.followed], Some(winner));

        one.action
    }

    #[test]
    fn chaque_action_est_essayee_une_fois_avant_qu_ucb1_choisisse() {
        let mut tree = Tree::new(std::f64::consts::SQRT_2);
        let mut tried: Vec<usize> = (0..3).map(|_| step(&mut tree, &["a", "b", "c"], 1)).collect();
        tried.sort_unstable();
        assert_eq!(tried, [0, 1, 2]);
        // Toutes perdues une fois, à égalité : la première de l'offre.
        assert_eq!(step(&mut tree, &["a", "b", "c"], 0), 0);
        // Une victoire sur deux (0,5 + √2·√(ln 5 / 2)) contre aucune sur une (√2·√(ln 5 / 1)) : 1,77 contre 1,79.
        assert_eq!(step(&mut tree, &["a", "b", "c"], 1), 1);
    }

    #[test]
    fn sans_exploration_la_meilleure_moyenne_est_reprise() {
        let mut tree = Tree::new(0.0);
        for _ in 0..2 {
            let one = tree.descend(ROOT, 0, keys(&["a", "b"]), &mut chance()).unwrap();
            tree.record(&[one.followed], Some(i64::from(one.action == 0)));
        }
        for _ in 0..5 {
            assert_eq!(step(&mut tree, &["a", "b"], 0), 1);
        }
    }

    #[test]
    fn une_action_illegale_dans_ce_monde_n_est_ni_suivie_ni_comptee_offerte() {
        let mut tree = Tree::new(1.0);
        step(&mut tree, &["a", "b"], 0);
        step(&mut tree, &["a", "b"], 0);
        for _ in 0..4 {
            // « a » n'est pas offerte ; « d » ne l'a jamais été : elle est essayée, puis disputée à « b ».
            assert!(step(&mut tree, &["d", "b"], 1) < 2);
        }
        let node = &tree.nodes[ROOT];
        let of = |key: &str| &node.edges[node.places[key]];
        assert_eq!((of("a").available, of("a").count.playouts()), (2, 1));
        assert_eq!((of("b").available, of("d").available), (6, 4));
        assert_eq!(of("b").count.playouts() + of("d").count.playouts(), 5);
    }

    #[test]
    fn une_seule_action_se_suit_sans_sortir_de_l_arbre_et_deux_de_meme_clef_n_en_font_qu_une() {
        let mut tree = Tree::new(1.0);
        let forced = tree.descend(ROOT, 0, keys(&["a", "a"]), &mut chance()).unwrap();
        let next = forced.next.expect("la descente continue");
        assert_eq!(forced.action, 0);
        let chosen = tree.descend(next, 1, keys(&["b", "c"]), &mut chance()).unwrap();
        assert!(chosen.next.is_none());
    }

    #[test]
    fn le_resultat_se_compte_pour_le_siege_de_chaque_arete() {
        let mut tree = Tree::new(1.0);
        let mine = tree.descend(ROOT, 0, keys(&["a"]), &mut chance()).unwrap();
        let theirs = tree
            .descend(mine.next.unwrap(), 1, keys(&["b"]), &mut chance())
            .unwrap();
        let path = [mine.followed, theirs.followed];
        tree.record(&path, Some(0));
        tree.record(&path, None);
        let count = |node: usize| tree.nodes[node].edges[0].count;
        assert_eq!((count(0).wins, count(0).draws, count(0).losses), (1, 1, 0));
        assert_eq!((count(1).wins, count(1).draws, count(1).losses), (0, 1, 1));
    }
}
