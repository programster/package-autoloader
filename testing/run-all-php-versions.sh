#!/bin/sh
# Runs lint and the smoke tests (testing/main.php) on every supported version of PHP, each in its own Docker
# container, then PHPStan once. This catches code that only works on newer versions of PHP than the minimum this
# package supports.
#
# Usage:
#   testing/run-all-php-versions.sh                # test every supported version
#   testing/run-all-php-versions.sh 8.3 8.5        # test only these versions
#   testing/run-all-php-versions.sh --rebuild      # rebuild the Docker images first (e.g. for the latest patch release)
#
# Requires Docker, and "composer install" to have been run, as the tests use the vendor/ directory.
# Exits with 0 if every version passed, or 1 if any failed.

SUPPORTED_VERSIONS="8.2 8.3 8.4 8.5 8.6"

SCRIPT_DIR=$(cd "$(dirname "$0")" && pwd)
REPO_DIR=$(dirname "$SCRIPT_DIR")
REBUILD=0
VERSIONS=""

for ARG in "$@"
do
    if [ "$ARG" = "--rebuild" ]
    then
        REBUILD=1
    else
        VERSIONS="$VERSIONS $ARG"
    fi
done

if [ -z "$VERSIONS" ]
then
    VERSIONS=$SUPPORTED_VERSIONS
fi

if [ ! -f "$REPO_DIR/vendor/autoload.php" ]
then
    echo "vendor/autoload.php is missing. Please run \"composer install\" first."
    exit 1
fi

FAILED_VERSIONS=""
PHPSTAN_FAILED=0

for VERSION in $VERSIONS
do
    IMAGE="autoloader-php${VERSION}-test"
    echo
    echo "################ PHP ${VERSION}"

    if [ "$REBUILD" -eq 1 ] || ! docker image inspect "$IMAGE" > /dev/null 2>&1
    then
        echo "building ${IMAGE}..."

        if ! docker build --quiet --pull --build-arg PHP_VERSION="$VERSION" --tag "$IMAGE" \
            "$SCRIPT_DIR/php-versions" > /dev/null
        then
            echo "FAILED to build the image for PHP ${VERSION}"
            FAILED_VERSIONS="$FAILED_VERSIONS $VERSION"
            continue
        fi
    fi

    # The tests need no network access, so it's switched off.
    if ! docker run --rm --network none --volume "$REPO_DIR":/src:ro "$IMAGE" \
        sh /src/testing/php-versions/run-in-container.sh
    then
        FAILED_VERSIONS="$FAILED_VERSIONS $VERSION"
    fi
done

# Static analysis only needs to run once. It runs on the lowest version tested, as that is the most likely to differ.
LOWEST_VERSION=$(echo $VERSIONS | tr ' ' '\n' | sort --version-sort | head --lines 1)
echo
echo "################ PHPStan (PHP ${LOWEST_VERSION})"

if ! docker run --rm --network none --volume "$REPO_DIR":/src:ro "autoloader-php${LOWEST_VERSION}-test" \
    sh -c 'cp --recursive /src /app && cd /app && php vendor/bin/phpstan --no-progress --memory-limit=1G'
then
    PHPSTAN_FAILED=1
fi

echo
if [ -z "$FAILED_VERSIONS" ] && [ "$PHPSTAN_FAILED" -eq 0 ]
then
    echo "All passed:" $VERSIONS
    exit 0
else
    [ -z "$FAILED_VERSIONS" ] || echo "FAILED on PHP:" $FAILED_VERSIONS
    [ "$PHPSTAN_FAILED" -eq 0 ] || echo "FAILED PHPStan"
    exit 1
fi
