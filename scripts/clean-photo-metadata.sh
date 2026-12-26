#!/usr/bin/env bash
# Prepare a new, private staging directory. Never overwrite an original.
set -euo pipefail
umask 077
if [[ $# != 2 || ! -d "$1" || -e "$2" ]]; then
  echo "Usage: $0 SOURCE_DIRECTORY NEW_DIRECTORY" >&2
  exit 1
fi
command -v exiftool >/dev/null
source_dir=$(realpath -- "$1")
mkdir -- "$2"
destination=$(realpath -- "$2")
# Preserve orientation, colour profiles, attribution and rights information.
exiftool -m -ext jpg -ext jpeg -ext png -ext webp -o "$destination/%f.%e" \
  -all= -tagsFromFile @ -ICC_Profile -EXIF:Orientation -EXIF:Artist -EXIF:Copyright \
  -IPTC:CodedCharacterSet -IPTC:By-line -IPTC:CopyrightNotice -IPTC:Credit -XMP-dc:Creator -XMP-dc:Rights \
  -XMP-xmpRights:All "$source_dir"
