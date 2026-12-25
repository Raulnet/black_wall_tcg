//! `campaign-game` — rejoue SEULE une partie d'une campagne, depuis la graine de la campagne et son rang (cyberpunk E14/3.1).
//!
//! ```text
//! campaign-game RANG [--trace] < requête.json     # make cyberpunk-campaign-game RANK=12 < requête.json
//! ```
//!
//! La requête est le corps de `POST /cyberpunk_tcg/campaign`, son enveloppe comprise ou non. La réponse, sur la sortie standard,
//! est `{"rank","seed","opponent","variant","game"}` : `game` est le `result` que la route `play` rend d'une partie, son
//! empreinte comprise. Code 2 quand la requête ne se lit pas, que le rang dépasse la campagne ou que la partie s'interrompt.

use std::io::Read;
use std::process::ExitCode;

use engine_cyberpunk::routes::campaign;
use engine_cyberpunk::state::to_php_json;
use serde_json::{Map, Value};

fn main() -> ExitCode {
    let args: Vec<String> = std::env::args().skip(1).collect();
    match run(&args) {
        Ok(written) => {
            println!("{written}");
            ExitCode::SUCCESS
        }
        Err(message) => {
            eprintln!("campaign-game : {message}");
            ExitCode::from(2)
        }
    }
}

fn run(args: &[String]) -> Result<String, String> {
    let (rank, trace) = match args {
        [rank] => (rank, false),
        [rank, flag] if flag == "--trace" => (rank, true),
        _ => return Err("usage : campaign-game RANG [--trace] < requête.json".to_owned()),
    };
    let rank: usize = rank.parse().map_err(|_| format!("« {rank} » n'est pas un rang"))?;
    let mut text = String::new();
    std::io::stdin()
        .read_to_string(&mut text)
        .map_err(|error| error.to_string())?;
    let mut body: Map<String, Value> = serde_json::from_str(&text).map_err(|error| error.to_string())?;
    body.remove("contract");
    body.remove("content");
    let campaign = campaign::read(&body).map_err(|refused| format!("{refused:?}"))?;
    let (Some(game), Some(played)) = (campaign.game(rank), campaign.replay(rank, trace)) else {
        return Err(format!(
            "la campagne a {} parties, de rang 0 au dernier",
            campaign.games()
        ));
    };
    let played = played.map_err(|broken| format!("{broken:?}"))?;
    let mut written = to_php_json(&game);
    written.pop(); // l'accolade fermante, remise après la partie

    Ok(format!("{written},\"game\":{}}}", played.write()))
}
