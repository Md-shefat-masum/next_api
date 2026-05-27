#!/bin/bash
# Zip selected directories (app, bootstrap, database, etc.)
# Usage: ./zip_selected.sh [output_name]

set -e
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR"

OUTPUT_NAME="${1:-selected_$(date +%Y%m%d_%H%M%S).zip}"

# Directories to include
DIRS=(app bootstrap config database public resources routes)

echo "Zipping: ${DIRS[*]}"
zip -r "$OUTPUT_NAME" "${DIRS[@]}"
echo "Created: $OUTPUT_NAME"
