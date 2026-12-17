#!/bin/bash
#
# Pushes the images of the given bake targets for one platform, without tags.
#
# The digests are written to a bake metadata file, which merge-manifests.sh
# uses to tag the multi-platform images.
#
# Usage: push-by-digest.sh <platform> <metadata file> <bake target or group>...

set -euo pipefail

if [ $# -lt 3 ]; then
  echo "Usage: $0 <platform> <metadata file> <bake target or group>..." >&2
  exit 1
fi

platform=$1
metadata_file=$2
shift 2

# Images pushed by digest can't have a tag, so replace the tags of each
# target with its repository.
overrides=()
while read -r target; do
  name=$(jq -r '.name' <<< "$target")
  repository=$(jq -r '.tags[0] // empty' <<< "$target")
  if [ -z "$repository" ]; then
    echo "Target $name has no tags." >&2
    exit 1
  fi
  overrides+=(--set "$name.tags=${repository%:*}")
done < <(docker buildx bake --print "$@" | jq -c '.target | to_entries[] | {name: .key, tags: .value.tags}')

docker buildx bake --pull \
  --set "*.platform=$platform" \
  --set '*.output=type=image,push-by-digest=true,name-canonical=true,push=true' \
  "${overrides[@]}" \
  --metadata-file "$metadata_file" \
  "$@"
