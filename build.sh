#!/bin/bash

PLUGIN_SLUG="page-to-md"
VERSION=$(grep -oP "Version:\s*\K[0-9.]+" "$PLUGIN_SLUG.php")
ZIP_NAME="${PLUGIN_SLUG}-${VERSION}.zip"
BUILD_DIR="build"

echo "Building ${ZIP_NAME}..."

# Clean previous build
rm -rf "$BUILD_DIR"
mkdir -p "$BUILD_DIR/$PLUGIN_SLUG"

# Copy plugin files
cp page-to-md.php "$BUILD_DIR/$PLUGIN_SLUG/"
cp uninstall.php "$BUILD_DIR/$PLUGIN_SLUG/"
cp composer.json "$BUILD_DIR/$PLUGIN_SLUG/"
cp composer.lock "$BUILD_DIR/$PLUGIN_SLUG/"
cp readme.txt "$BUILD_DIR/$PLUGIN_SLUG/"
cp -r includes "$BUILD_DIR/$PLUGIN_SLUG/"
cp -r vendor "$BUILD_DIR/$PLUGIN_SLUG/"

# Create zip
cd "$BUILD_DIR"
zip -r "../$ZIP_NAME" "$PLUGIN_SLUG" -x "*.DS_Store"
cd ..

# Clean up
rm -rf "$BUILD_DIR"

echo "Done! Created ${ZIP_NAME}"
