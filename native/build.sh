#!/bin/bash
# Build le moteur natif Core + tous les plugins enregistrés.
# Usage: ./build.sh [output]
set -e
DIR="$(cd "$(dirname "$0")" && pwd)"
OUT="${1:-$DIR/native-engine}"

# Tous les .cpp des plugins + le main du Core
PLUGINS=$(find "$DIR/plugins" -name "*.cpp" ! -name "*_test.cpp")
g++ -std=c++17 -O2 -o "$OUT" \
    "$DIR/core/main.cpp" \
    $PLUGINS \
    -pthread \
    -I "$DIR/core" \
    -I "$DIR/plugins/cyberpunk"
echo "built: $OUT"
