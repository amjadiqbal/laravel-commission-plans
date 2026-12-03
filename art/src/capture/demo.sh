#!/usr/bin/env bash
# Builds art/demo.gif and art/demo.mp4 from demo.mjs's frames: downline 2.6 s, form 1.8 s, ledger 3.4 s (the concat
# demuxer plays the repeated last entry again, so it is listed at 1.7 s). Usage: demo.sh <frames dir> <art dir>
set -euo pipefail
F=$1; A=$2; L=$F/list.txt
printf "file '%s'\nduration 2.6\nfile '%s'\nduration 1.8\nfile '%s'\nduration 1.7\nfile '%s'\n" "$F/f000.png" "$F/f001.png" "$F/f002.png" "$F/f002.png" > "$L"
ffmpeg -loglevel error -y -f concat -safe 0 -i "$L" -vf "fps=10,scale=800:-1:flags=lanczos,split[a][b];[a]palettegen=max_colors=96:stats_mode=diff[p];[b][p]paletteuse=dither=none:diff_mode=rectangle" "$A/demo.gif"
ffmpeg -loglevel error -y -f concat -safe 0 -i "$L" -vf "fps=30,format=yuv420p" -c:v libx264 -crf 23 -preset slow -movflags +faststart -an "$A/demo.mp4"
