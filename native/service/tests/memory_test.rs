//! La mémoire d'un travail, avec l'allocateur du service (cyberpunk E17/2.7). Un seul test : le pic est celui du processus.
#![cfg(target_os = "linux")]

use std::hint::black_box;
use std::thread;

use engine_core::memory;

/// Seize millions d'octets en petits blocs sur chacun de huit fils, comme une campagne partage ses parties.
fn work() {
    thread::scope(|scope| {
        for _ in 0..8 {
            scope.spawn(|| black_box((0..64_000).map(|_| Box::new([1_u8; 256])).collect::<Vec<_>>()).len());
        }
    });
}

/// Sans [`engine_service::give_back`], mimalloc garde ce que ces fils ont rendu, et le petit travail en rend le pic.
#[test]
fn un_petit_travail_ne_compte_pas_ce_que_l_allocateur_gardait_du_gros() {
    assert!(engine_service::ALLOCATOR.is_some());
    memory::given_back_by(engine_service::give_back);

    let big = memory::watch();
    work();
    let peak = big.peak().unwrap();
    drop(big);

    let small = memory::watch().peak().unwrap();
    assert!(small < peak / 2, "{small} octets après un pic de {peak}");
}
