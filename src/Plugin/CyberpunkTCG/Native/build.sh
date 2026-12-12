#!/bin/bash
# Build le moteur natif Cyberpunk
# Usage: ./build.sh [output]
set -e
DIR="$(cd "$(dirname "$0")" && pwd)"
OUT="${1:-$DIR/cyberpunk-native}"
g++ -std=c++17 -O2 -o "$OUT" "$DIR/main.cpp" -pthread
echo "built: $OUT"
