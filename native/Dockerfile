# syntax=docker/dockerfile:1
#
# L'image du moteur natif (cyberpunk E11/1.1, ADR 0815) : seul le code source Rust est suivi, l'image installe
# l'outillage et compile. Trois étages, dont deux servent :
#
#   toolchain  l'outillage Rust, épinglé — c'est aussi l'image du service `cargo` de compose.yaml, où tournent
#              `make cyberpunk-rust-test` et `cyberpunk-rust-lint` ;
#   build      compile l'exécutable `engine` en mode release ;
#   runtime    ne garde que l'exécutable, sur une Debian minimale : l'image du service `engine`.

# Rust 1.100.1, épinglé : une mise à jour du compilateur se décide, elle n'arrive pas avec un `docker pull`. L'image
# officielle n'embarque ni `clippy` (l'analyse statique) ni `rustfmt` (le formatage) : ils s'ajoutent ici, de la même
# version que le compilateur.
FROM rust:1.100.1-slim-trixie AS toolchain
RUN rustup component add clippy rustfmt \
    && mkdir -p /usr/local/cargo/registry /target \
    && chmod 1777 /usr/local/cargo/registry /target
# `target/` hors de l'arbre monté : ce que la compilation produit vit dans un volume, jamais dans le dépôt.
ENV CARGO_TARGET_DIR=/target
WORKDIR /native

FROM toolchain AS build
COPY . .
# Les deux montages de cache gardent les paquets téléchargés et la compilation des dépendances d'une construction à la
# suivante : seul le code qui a changé se recompile. `--locked` refuse de compiler si `Cargo.lock` n'est pas à jour.
RUN --mount=type=cache,target=/usr/local/cargo/registry \
    --mount=type=cache,target=/target \
    cargo build --release --locked --bin engine \
    && cp /target/release/engine /usr/local/bin/engine

# La même Debian que l'image de l'outillage, donc la même bibliothèque C que celle contre laquelle l'exécutable a été lié.
FROM debian:trixie-slim AS runtime
COPY --from=build /usr/local/bin/engine /usr/local/bin/engine
USER nobody
ENV ENGINE_ADDR=0.0.0.0:8080
EXPOSE 8080
CMD ["engine"]
