#!/usr/bin/env bash
# Supplemental native-libxml lane for Specification §23.8.
# The regular DevKit gates remain mandatory and unchanged.
set -euo pipefail

# Official docker-library/repo-info, php:8.4-cli-alpine, linux/amd64;
# metadata blob 2d3895f889de9d87ff0383cd8d348454913ea27e records PHP 8.4.29
# on Alpine 3.25.1 and the signed PHP source verification.
image='docker.io/library/php@sha256:6e5bd1f1a3e53becac3e2ed3c268dcfa58d2b490d31385d9bab463872ede46ef'
: "${RUNNER_TEMP:?GitHub-hosted runner required}"
: "${KCODE_SHA256:?admitted PHAR digest required}"
tool="$(command -v kcode)"
directory="$(mktemp -d "$RUNNER_TEMP/serializer-native-xml.XXXXXX")"
trap 'rm -rf "$directory"' EXIT
install -m 0444 "$tool" "$directory/kcode.phar"
printf '%s  %s\n' "$KCODE_SHA256" "$directory/kcode.phar" | sha256sum -c -

docker pull --platform linux/amd64 "$image"
docker image inspect "$image" --format '{{.Id}} {{json .RepoDigests}}'

# No credentials, network access, host socket or extra capabilities enter
# the test container. The host has already installed both committed locks.
docker run --rm --platform linux/amd64 --network none --cap-drop ALL \
    --security-opt no-new-privileges --user "$(id -u):$(id -g)" \
    --env HOME=/tmp --read-only --tmpfs /tmp:rw,nosuid,nodev \
    --mount "type=bind,source=$PWD,target=/work" \
    --mount "type=bind,source=$directory/kcode.phar,target=/kcode.phar,readonly" \
    --workdir /work "$image" sh -ec '
        php -r '"'"'
            printf("PHP %s; libxml compiled %s; loaded %s\n", PHP_VERSION, LIBXML_DOTTED_VERSION, LIBXML_LOADED_VERSION);
            if (PHP_VERSION !== "8.4.29" || LIBXML_VERSION < 21300
                || (int) LIBXML_LOADED_VERSION < 21300 || !defined("LIBXML_NO_XXE")) {
                exit(1);
            }
        '"'"'
        php /kcode.phar --no-docker test --filter parserOptionsDisableExternalEntitiesWhereLibxmlSupportsIt
        php /kcode.phar --no-docker test
    '
