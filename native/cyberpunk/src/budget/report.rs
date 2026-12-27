//! Les tables du rapport, en Markdown, lues du journal. Chaque nombre avec son échantillon ; aucun verdict.

use std::fmt::Write;

use sha2::{Digest, Sha256};

use super::game::{Game, Outcome, Searches};
use super::{BUDGETS, Series, TIMED};

pub fn tables(series: &[Series], exploration: f64, games: &[Game]) -> String {
    let mut text = format!("Constante d'exploration : {exploration}\n\n");
    rates(&mut text, series, games);
    text.push('\n');
    decisions(&mut text, games);
    text.push('\n');
    searches(&mut text, games);
    for game in games.iter().filter(|game| game.interrupted.is_some()) {
        let _ = writeln!(
            text,
            "\nSans résultat : {}, rang {} : {:?}",
            game.series, game.rank, game.interrupted
        );
    }

    text
}

/// Les parties d'une série jusqu'au volume réglé, dans l'ordre de leurs rangs.
fn of<'g>(series: &Series, games: &'g [Game]) -> Vec<&'g Game> {
    let name = series.name();
    let mut played: Vec<&Game> = games
        .iter()
        .filter(|game| game.series == name && game.rank < series.games)
        .collect();
    played.sort_by_key(|game| game.rank);

    played
}

fn rates(text: &mut String, series: &[Series], games: &[Game]) {
    text.push_str("| Série | Réglé | Jouées | Victoires | Nulles | Défaites | Taux de victoire | Joué premier : victoires / parties | Joué second | Empreinte |\n|---|---:|---:|---:|---:|---:|---:|---:|---:|---|\n");
    for one in series {
        let played = of(one, games);
        let count = |outcome| played.iter().filter(|game| game.outcome == outcome).count();
        let at = |first| {
            let there = played.iter().filter(|game| game.first == Some(first));
            let wins = there.clone().filter(|game| game.outcome == Outcome::Win).count();
            format!("{wins} / {}", there.count())
        };
        let wins = count(Outcome::Win);
        let _ = writeln!(
            text,
            "| {} | {} | {} | {wins} | {} | {} | {} | {} | {} | `{}` |",
            one.name(),
            one.games,
            played.len(),
            count(Outcome::Draw),
            count(Outcome::Loss),
            percent(wins as u64, played.len() as u64),
            at(true),
            at(false),
            fingerprint(&played),
        );
    }
}

/// Celle des parties d'une série : le SHA-256 de leurs empreintes, dans l'ordre des rangs.
fn fingerprint(games: &[&Game]) -> String {
    let prints: Vec<&str> = games.iter().map(|game| game.fingerprint.as_str()).collect();
    let digest = Sha256::digest(prints.join("\n"));

    digest[..6].iter().map(|byte| format!("{byte:02x}")).collect()
}

fn decisions(text: &mut String, games: &[Game]) {
    text.push_str("| Tirages | Parties, un fil | Décisions | Décision, médiane | 9 sur 10 sous | La plus lente | Au-delà de 10 s | Partie, médiane | La plus courte | La plus longue |\n|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|\n");
    for playouts in BUDGETS {
        let name = format!("{playouts}/baseline");
        let timed = |game: &&Game| game.series == name && game.threads == 1 && game.rank < TIMED;
        let timed: Vec<&Game> = games.iter().filter(timed).collect();
        let mut each: Vec<u64> = timed
            .iter()
            .flat_map(|game| &game.searches[game.seat].micros)
            .copied()
            .collect();
        let mut whole: Vec<u64> = timed.iter().map(|game| game.micros).collect();
        each.sort_unstable();
        whole.sort_unstable();
        let _ = writeln!(
            text,
            "| {playouts} | {} | {} | {} | {} | {} | {} | {} | {} | {} |",
            whole.len(),
            each.len(),
            seconds(at(&each, 5)),
            seconds(at(&each, 9)),
            seconds(at(&each, 10)),
            each.iter().filter(|micros| **micros > 10_000_000).count(),
            seconds(at(&whole, 5)),
            seconds(at(&whole, 0)),
            seconds(at(&whole, 10)),
        );
    }
}

/// Toutes séries confondues, le budget étant celui du siège qui cherche.
fn searches(text: &mut String, games: &[Game]) {
    text.push_str("| Tirages | Décisions | Tirages joués | Sans fin | Exemplaires partagés | Autre action, réunis |\n|---:|---:|---:|---:|---:|---:|\n");
    for playouts in BUDGETS {
        let searches: Vec<&Searches> = games.iter().flat_map(|game| of_budget(game, playouts)).collect();
        let decisions = searches.iter().map(|one| one.micros.len() as u64).sum::<u64>();
        let split = searches.iter().map(|one| u64::from(one.split)).sum::<u64>();
        let changed = searches.iter().map(|one| u64::from(one.changed)).sum::<u64>();
        let _ = writeln!(
            text,
            "| {playouts} | {decisions} | {} | {} | {split} ({}) | {changed} ({}) |",
            decisions * u64::from(playouts),
            searches.iter().map(|one| one.unfinished).sum::<u64>(),
            percent(split, decisions),
            percent(changed, decisions),
        );
    }
}

fn of_budget(game: &Game, playouts: u32) -> Option<&Searches> {
    let (studied, rival) = game.series.split_once('/')?;
    let playouts = playouts.to_string();
    if studied == playouts {
        return Some(&game.searches[game.seat]);
    }

    (rival == playouts).then(|| &game.searches[1 - game.seat])
}

/// La valeur aux `tenths` dixièmes d'une liste rangée ; dix : la dernière.
fn at(sorted: &[u64], tenths: usize) -> Option<u64> {
    sorted
        .get((sorted.len() * tenths / 10).min(sorted.len().saturating_sub(1)))
        .copied()
}

fn seconds(micros: Option<u64>) -> String {
    match micros {
        None => "—".to_owned(),
        Some(micros) if micros < 1_000_000 => format!("{} ms", (micros + 500) / 1_000),
        Some(micros) => format!("{:.1} s", micros as f64 / 1e6).replace('.', ","),
    }
}

fn percent(part: u64, whole: u64) -> String {
    match whole {
        0 => "—".to_owned(),
        _ => format!("{:.1} %", 100.0 * part as f64 / whole as f64).replace('.', ","),
    }
}
