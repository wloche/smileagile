<?php
/**
 * Class ReleaseCheckTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Core\IntegrationTest;

/**
 * Class ReleaseCheckTest
 *
 * A release's checks: its zip (scripts/source/release-zip-check.sh, run by release.sh), on small made-up zips; the
 * deployed version (scripts/source/release-check.sh), on the stack the tests run against
 *
 * @package Tests\IntegrationTests
 */
class ReleaseCheckTest extends IntegrationTest
{

    /** @var string The scripts */
    private const SCRIPTS = __DIR__ . '/../../scripts/source';

    /** @var string The app's address, as the tests call it (IntegrationTest::DEFAULT_URI) */
    private const ADDRESS = 'http://localhost';

    /** @var string[] What a zip needs, its version aside (`%s`) */
    private const FILES = [
        'composer.json', 'composer.lock', 'CHANGELOG.md',
        '.ebextensions/02_php-settings.config', '.ebextensions/10_security-group.config',
        '.ebextensions/20_database.config', '.ebextensions/24_update_database.sh',
        '.platform/httpd/conf.d/cloudfront.conf', '.platform/hooks/postdeploy/10_logrotate.sh',
        'public/index.php', 'public/.htaccess', 'public/openapi.json', 'public/openapi.yaml',
        'public/assets/css/%s/smileagile.min.css', 'public/assets/js/%s/main.min.js',
        'public/assets/js/%s/jquery-4.0.0.min.js', 'public/assets/skills/%s/smileagile-skills.zip',
        'scripts/database/upgrades/upgrade-00001.sql', 'src/templates/layout.html',
        'src/locale/fr/LC_MESSAGES/happiness.mo',
    ];

    /** @var string The test's folder, removed after it */
    private string $folder;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        if (!is_file(self::SCRIPTS . '/release-check.sh')) {
            $this->markTestSkipped('The release scripts (scripts/source/): not in a release zip');
        }
        $this->folder = sys_get_temp_dir() . '/release-check-test-' . bin2hex(random_bytes(4));
        mkdir($this->folder);
    }

    /**
     * The test's folder removed (IntegrationTest::tearDown() is final)
     */
    #[After]
    protected function removeFolder(): void
    {
        if (isset($this->folder)) {
            exec('rm -rf ' . escapeshellarg($this->folder));
        }
    }

    /**
     * A complete zip of the tag's version and flavor passes
     */
    #[Test]
    public function zipAccepted(): void
    {
        [$code, $output] = self::script('release-zip-check.sh', $this->zip(), 'v1.2.3', 'prod');

        $this->assertSame(0, $code, $output);
        $this->assertStringContainsString('checked, version 1.2.3, PROD', $output);

        [$code, $output] = self::script('release-zip-check.sh', $this->zip(), '1.2.3', 'prod');
        $this->assertSame(0, $code, "The tag without its v: $output");
    }

    /**
     * @return array<string, array{string, string, string|null, string|null, string}> The tag, the flavor, a file left
     *                                                                                out, one added, the reason shown
     */
    public static function refusedZips(): array
    {
        return [
            'another version' => ['v1.2.4', 'prod', null, null, "version is '1.2.3', the tag is 'v1.2.4'"],
            'another flavor' => ['v1.2.3', 'uat', null, null, "DEPLOYED_ENV isn't _UAT"],
            'no composer.lock' => ['v1.2.3', 'prod', 'composer.lock', null, 'Missing in the zip: composer.lock'],
            'no hidden folder' => ['v1.2.3', 'prod', '.ebextensions/20_database.config', null, 'Missing in the zip: .ebextensions/20_database.config'],
            'no stylesheet' => ['v1.2.3', 'prod', 'public/assets/css/%s/smileagile.min.css', null, 'Missing in the zip: public/assets/css/1.2.3/smileagile.min.css'],
            'a Photoshop source' => ['v1.2.3', 'prod', null, 'src/images/logo.PSD', 'Photoshop sources in the zip: src/images/logo.PSD'],
        ];
    }

    /**
     * Another version, another flavor, a file missing or too many: refused, with the reason
     */
    #[Test]
    #[DataProvider('refusedZips')]
    public function zipRefused(string $tag, string $flavor, ?string $without, ?string $with, string $reason): void
    {
        [$code, $output] = self::script('release-zip-check.sh', $this->zip($without, $with), $tag, $flavor);

        $this->assertSame(1, $code, $output);
        $this->assertStringContainsString($reason, $output);
        $this->assertStringContainsString('1 problem(s), not to deploy', $output, 'This one only');
    }

    /**
     * After a deploy: the stack the tests run against is the local version
     */
    #[Test]
    public function deployed(): void
    {
        [$code, $output] = self::script('release-check.sh', 'after', self::ADDRESS);

        $this->assertSame(0, $code, $output);
        $this->assertStringContainsString(Env::getVersion() . ' is deployed', $output);
    }

    /**
     * A newer local version, its database too: a snapshot to take before its deploy; not deployed yet after it
     */
    #[Test]
    public function newerVersion(): void
    {
        $check = $this->localCopy('99.0.1', 99999);

        [$code, $output] = self::execute($check, 'before', self::ADDRESS);
        $this->assertSame(0, $code, $output);
        $this->assertStringContainsString('SNAPSHOT NEEDED', $output);
        $this->assertStringContainsString('--db-snapshot-identifier smileagile-before-99-0-1', $output);

        [$code, $output] = self::execute($check, 'after', self::ADDRESS);
        $this->assertSame(1, $code, $output);
        $this->assertStringContainsString("FAILED Version: '" . Env::getVersion() . "', expected '99.0.1'", $output);
        $this->assertStringContainsString('FAILED Database version', $output);
        $this->assertStringContainsString('2 check(s) failed', $output, 'The others pass');
    }

    /**
     * Before a deploy, the zip `eb deploy` would send: the former version's (to build), missing, refused, the right one
     */
    #[Test]
    public function zipToDeploy(): void
    {
        $check = $this->localCopy('99.0.1', 99999);
        $this->artifact('/former/smileagile-99.0.0-prod.zip');
        [$code, $output] = self::execute($check, 'before', self::ADDRESS);
        $this->assertSame(0, $code, $output);
        $this->assertStringContainsString("99.0.1 isn't built (make build), eb deploy would send: /former/smileagile-99.0.0-prod.zip", $output);
        $this->assertStringContainsString('Ready to build 99.0.1', $output);
        $this->assertStringNotContainsString('Ready to deploy', $output);

        $zip = "$this->folder/smileagile-99.0.1-prod.zip";
        $this->artifact($zip);
        [$code, $output] = self::execute($check, 'before', self::ADDRESS);
        $this->assertSame(1, $code, $output);
        $this->assertStringContainsString("$zip doesn't exist", $output);

        rename($this->zip('composer.lock', null, '99.0.1'), $zip);
        [$code, $output] = self::execute($check, 'before', self::ADDRESS);
        $this->assertSame(1, $code, $output);
        $this->assertStringContainsString('Missing in the zip: composer.lock', $output);

        unlink($zip);
        rename($this->zip(null, null, '99.0.1'), $zip);
        [$code, $output] = self::execute($check, 'before', self::ADDRESS);
        $this->assertSame(0, $code, $output);
        $this->assertStringContainsString('checked, version 99.0.1, PROD', $output);
        $this->assertStringContainsString('Ready to deploy 99.0.1', $output);
    }

    /**
     * An older local version: not to deploy. No answer: a failure, not a success
     */
    #[Test]
    public function olderVersionOrNoAnswer(): void
    {
        [$code, $output] = self::execute($this->localCopy('0.0.1', 1), 'before', self::ADDRESS);
        $this->assertSame(1, $code, $output);
        $this->assertStringContainsString('the local one (0.0.1) is older', $output);
        $this->assertStringContainsString('the local one (1) is older', $output);

        [$code, $output] = self::script('release-check.sh', 'after', 'http://localhost:1');
        $this->assertSame(1, $code, $output);
        $this->assertStringContainsString("doesn't answer", $output);
    }

    /**
     * A made-up zip, a production one
     *
     * @param string|null $without A file left out
     * @param string|null $with A file added
     * @param string $version Its version
     *
     * @return string Its path
     */
    private function zip(?string $without = null, ?string $with = null, string $version = '1.2.3'): string
    {
        $path = $this->folder . '/release.zip';
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($path, \ZipArchive::CREATE));
        $zip->addFromString('src/classes/Core/Env.php', self::env($version, '_PROD'));
        foreach (array_filter([...self::FILES, $with]) as $file) {
            if ($file !== $without) {
                $zip->addFromString(sprintf($file, $version), 'x');
            }
        }
        $zip->close();

        return $path;
    }

    /**
     * release-check.sh in a made-up repository: another local version and last upgrade
     *
     * @return string The script's path
     */
    private function localCopy(string $version, int $database): string
    {
        foreach (['scripts/source', 'scripts/database/upgrades', 'src/classes/Core'] as $folder) {
            mkdir("$this->folder/$folder", 0777, true);
        }
        file_put_contents("$this->folder/src/classes/Core/Env.php", self::env($version, '_PROD'));
        file_put_contents(sprintf('%s/scripts/database/upgrades/upgrade-%05d.sql', $this->folder, $database), '');
        foreach (['release-check.sh', 'release-zip-check.sh'] as $script) {
            copy(self::SCRIPTS . "/$script", "$this->folder/scripts/source/$script");
        }

        return "$this->folder/scripts/source/release-check.sh";
    }

    /**
     * The EB CLI's configuration in the made-up repository: the zip it deploys
     */
    private function artifact(string $path): void
    {
        if (!is_dir("$this->folder/.elasticbeanstalk")) {
            mkdir("$this->folder/.elasticbeanstalk");
        }
        file_put_contents("$this->folder/.elasticbeanstalk/config.yml", "deploy:\n  artifact: $path\nglobal:\n  application_name: test\n");
    }

    /**
     * An Env.php with what the scripts read
     */
    private static function env(string $version, string $deployedEnv): string
    {
        [$major, $minor, $patch] = explode('.', $version);

        return <<<PHP
            <?php
            namespace Core;
            class Env
            {
                private const string _PROD = 'PROD';
                private const int VERSION_MAJOR = $major;
                private const int VERSION_MINOR = $minor;
                private const int VERSION_PATCH = $patch;
                private const string DEPLOYED_ENV = self::$deployedEnv;
                public static function getVersion(): string { return '$version'; }
            }
            PHP;
    }

    /**
     * @return array{int, string} The exit status, the output
     */
    private static function script(string $name, string ...$arguments): array
    {
        return self::execute(self::SCRIPTS . "/$name", ...$arguments);
    }

    /**
     * @return array{int, string} The exit status, the output
     */
    private static function execute(string $path, string ...$arguments): array
    {
        exec('bash ' . implode(' ', array_map(escapeshellarg(...), [$path, ...$arguments])) . ' 2>&1', $output, $code);

        return [$code, implode("\n", $output)];
    }
}
