#!/bin/bash
#
# Creates the tags of multi-platform images from images pushed by digest.
#
# Each platform is built on its own runner and pushed without tags, see the
# push-by-digest target in Makefile. This reads the digests from their bake
# metadata files and points every tag of a target to all platforms.
#
# Usage: merge-manifests.sh <metadata dir> <bake target or group>...

set -euo pipefail

if [ $# -lt 2 ]; then
  echo "Usage: $0 <metadata dir> <bake target or group>..." >&2
  exit 1
fi

metadata_dir=$1
shift

shopt -s nullglob
metadata_files=("$metadata_dir"/*.json)
if [ ${#metadata_files[@]} -eq 0 ]; then
  echo "No metadata files in $metadata_dir." >&2
  exit 1
fi

targets=$(docker buildx bake --print "$@" | jq -c '.target | to_entries[] | {name: .key, tags: .value.tags}')

while read -r target; do
  name=$(jq -r '.name' <<< "$target")
  mapfile -t tags < <(jq -r '.tags[]' <<< "$target")

  if [ ${#tags[@]} -eq 0 ]; then
    echo "Target $name has no tags." >&2
    exit 1
  fi
  # All tags of a target are in the same repository.
  repository=${tags[0]%:*}

  args=()
  for tag in "${tags[@]}"; do
    args+=(--tag "$tag")
  done

  for file in "${metadata_files[@]}"; do
    digest=$(jq -r --arg name "$name" '.[$name]["containerimage.digest"] // empty' "$file")
    if [ -z "$digest" ]; then
      echo "No digest for $name in $file." >&2
      exit 1
    fi
    args+=("$repository@$digest")
  done

  echo "Creating ${tags[*]}"
  docker buildx imagetools create "${args[@]}"
done <<< "$targets"
