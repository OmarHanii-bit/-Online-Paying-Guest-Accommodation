#!/bin/sh
# Renders every PlantUML source to SVG and PNG.
#   sh render.sh                 (downloads plantuml.jar on first run)
#   PLANTUML_JAR=/path/to.jar sh render.sh
# Needs Java 8+ on PATH. SVG/PNG output is derived; the .puml files under
# docs/diagrams/src are generated from docs/design.md by split-puml.js.
set -e
cd "$(dirname "$0")/.."

JAR="${PLANTUML_JAR:-tools/plantuml.jar}"
if [ ! -f "$JAR" ]; then
  echo "downloading PlantUML to $JAR"
  curl -fsSL -o tools/plantuml.jar https://github.com/plantuml/plantuml/releases/latest/download/plantuml.jar
  JAR=tools/plantuml.jar
fi

command -v java >/dev/null || { echo "java is not on PATH"; exit 1; }
rm -rf src/svg src/png
# PlantUML resolves -o relative to each source file, so give it absolute paths
SVG="$(pwd)/svg" PNG="$(pwd)/png"
rm -rf "$SVG" "$PNG"
mkdir -p "$SVG" "$PNG"
java -jar "$JAR" -tsvg -o "$SVG" "src/*.puml"
# PlantUML clamps a PNG at 4096 px and squashes the drawing off aspect, so the PNG pass picks
# a safe dpi per diagram and re-measures its own output — see render-png.py.
python tools/render-png.py
echo "svg=$(ls "$SVG" | wc -l) png=$(ls "$PNG" | wc -l)"
