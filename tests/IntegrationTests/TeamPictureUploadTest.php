<?php
/**
 * Class TeamPictureUploadTest
 *
 * @package Tests\IntegrationTests
 */

declare(strict_types=1);

namespace Tests\IntegrationTests;

use Core\Env;
use PHPUnit\Framework\Attributes\AfterClass;
use PHPUnit\Framework\Attributes\BeforeClass;
use PHPUnit\Framework\Attributes\Test;
use Teams\Pictures\LocalStorage;
use Tests\Core\IntegrationTest;

/**
 * Class TeamPictureUploadTest
 *
 * A team's picture uploaded through its settings, in dev: the local folder (no S3 outside production). Checked (1200×630
 * at least, JPEG or PNG), a new name per picture, the previous one deleted; refused otherwise (422), the team's picture
 * unchanged; a larger one may be cropped by the chats: the settings say it. Removed by its owner only, the vote link's
 * image back to SmileAgile's; deleted with its team.
 *
 * Fixtures: teams named `team-picture-test-`, the first administrator's, deleted before and after with their surveys
 * and pictures.
 *
 * @package Tests\IntegrationTests
 */
class TeamPictureUploadTest extends IntegrationTest
{

    /** The team's owner: the first administrator */
    protected ?int $userId = 1;

    /** @var string Prefix of the fixtures */
    private const PREFIX = 'team-picture-test-';

    /**
     * Delete the fixtures: the team, its ownership, its pictures
     */
    #[BeforeClass]
    #[AfterClass]
    public static function deleteFixtures(): void
    {
        $db = Env::getDb();
        $storage = new LocalStorage();
        foreach ($db->query("SELECT team_id, picture_name FROM team WHERE name LIKE '" . self::PREFIX . "%'")->fetchAll(\PDO::FETCH_ASSOC) as $team) {
            foreach (glob(dirname(__DIR__, 2) . '/public/assets/images/teams/' . $team['team_id'] . '_*') as $file) {
                $storage->delete(basename($file));
            }
            $db->prepare('DELETE FROM survey WHERE team_id = ?')->execute([$team['team_id']]);
            $db->prepare('DELETE FROM ownership WHERE team_id = ?')->execute([$team['team_id']]);
            $db->prepare('DELETE FROM team WHERE team_id = ?')->execute([$team['team_id']]);
        }
    }

    /**
     * A team of the first administrator
     *
     * @param string $suffix Its name after the prefix
     *
     * @return int Its ID
     */
    private function team(string $suffix): int
    {
        $db = Env::getDb();
        $db->prepare("INSERT INTO team (uuid, name) VALUES (UUID(), :name)")->execute(['name' => self::PREFIX . $suffix]);
        $teamId = (int) $db->lastInsertId();
        $db->prepare("INSERT INTO ownership (user_id, resource, team_id) VALUES (:user_id, 'teams', :team_id)")
            ->execute(['user_id' => 1, 'team_id' => $teamId]);

        return $teamId;
    }

    /**
     * A PNG made with GD
     *
     * @param int $width
     * @param int $height
     *
     * @return string Its content
     */
    private static function png(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 16, 185, 129));
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    /**
     * Upload a picture as the team's settings do (multipart, `picture`)
     *
     * @param int $teamId
     * @param string|null $content Null: no file
     * @param string $filename
     *
     * @return \Psr\Http\Message\ResponseInterface
     */
    private function upload(int $teamId, ?string $content, string $filename = 'picture.png'): \Psr\Http\Message\ResponseInterface
    {
        $multipart = $content === null
            ? [['name' => 'other', 'contents' => 'x']]
            : [['name' => 'picture', 'contents' => $content, 'filename' => $filename]];

        return $this->getHttp()->post("/api/teams/$teamId/picture", ['multipart' => $multipart, 'http_errors' => false]);
    }

    /**
     * Upload, replace, refuse: the folder and the team's `picture_name` follow
     */
    #[Test]
    public function uploadReplaceRefuse(): void
    {
        $db = Env::getDb();
        $teamId = $this->team('team');
        $folder = dirname(__DIR__, 2) . '/public/assets/images/teams/';
        $pictureName = fn () => $db->query("SELECT picture_name FROM team WHERE team_id = $teamId")->fetchColumn();

        //--- A 1200×630 PNG: kept locally under a new name
        $response = $this->upload($teamId, self::png(1200, 630));
        $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());
        $first = json_decode((string) $response->getBody(), true);
        $this->assertMatchesRegularExpression('/^' . $teamId . '_[0-9a-f]{16}\.png$/', $first['picture_name']);
        $this->assertSame('/assets/images/teams/' . $first['picture_name'], $first['url']);
        $this->assertFalse($first['may_be_cropped']);
        $this->assertFileExists($folder . $first['picture_name']);
        $this->assertSame($first['picture_name'], $pictureName());

        //--- A 1200×630 JPEG: a new name, the previous file deleted
        $response = $this->upload($teamId, file_get_contents(dirname(__DIR__) . '/fixtures/team-picture-1200x630.jpg'), 'picture.jpg');
        $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());
        $second = json_decode((string) $response->getBody(), true)['picture_name'];
        $this->assertStringEndsWith('.jpg', $second);
        $this->assertFileExists($folder . $second);
        $this->assertFileDoesNotExist($folder . $first['picture_name'], 'The previous picture deleted');

        //--- Smaller: refused, not resized; the team keeps its picture
        $response = $this->upload($teamId, self::png(1000, 500));
        $this->assertSame(422, $response->getStatusCode());
        $this->assertStringContainsString('1200×630 px at least', (string) $response->getBody());
        $this->assertSame($second, $pictureName());

        //--- Larger: accepted, the chats may crop it; the previous one deleted
        $response = $this->upload($teamId, self::png(1600, 900));
        $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());
        $larger = json_decode((string) $response->getBody(), true);
        $this->assertSame([1600, 900, true], [$larger['width'], $larger['height'], $larger['may_be_cropped']]);
        $this->assertFileDoesNotExist($folder . $second, 'The previous picture deleted');
        $second = $larger['picture_name'];

        //--- No file (the settings saved without a new picture): nothing changes
        $this->assertSame(204, $this->upload($teamId, null)->getStatusCode());
        $this->assertSame($second, $pictureName());

        //--- The settings: the picture's preview, its size and the cropping disclaimer
        $page = (string) $this->getHttp()->get("/views/teams/$teamId")->getBody();
        $this->assertStringContainsString('src="/assets/images/teams/' . $second . '"', $page);
        $this->assertStringContainsString('1200×630 px at least, JPEG or PNG, 5 MB at most', $page);
        $this->assertStringContainsString('id="picture-cropped-current"', $page, 'Larger: the chats may crop it');
        $this->assertStringContainsString('it may be cropped', $page);
        $this->assertStringContainsString('accept="image/jpeg,image/png"', $page);
    }

    /**
     * Removed by its owner: the file and `picture_name` gone, the settings and the vote link without it; no picture:
     * nothing to do (204)
     */
    #[Test]
    public function remove(): void
    {
        $db = Env::getDb();
        $teamId = $this->team('remove');
        $folder = dirname(__DIR__, 2) . '/public/assets/images/teams/';
        $db->prepare("INSERT INTO survey (uuid, name, is_anonymous, team_id) VALUES (:uuid, 'Sprint 1', 1, :team_id)")
            ->execute(['uuid' => $surveyUuid = bin2hex(random_bytes(18)), 'team_id' => $teamId]);
        $ogImage = function () use ($surveyUuid): string {
            $page = (string) $this->getHttp()->get("/views/surveys/$surveyUuid/votes?lang=en")->getBody();
            preg_match('/<meta property="og:image" content="([^"]+)"/', $page, $match);

            return $match[1] ?? '';
        };

        $response = $this->upload($teamId, self::png(1200, 630));
        $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());
        $name = json_decode((string) $response->getBody(), true)['picture_name'];
        $this->assertStringEndsWith('/assets/images/teams/' . $name, $ogImage(), "The vote link: the team's picture");
        $this->assertStringContainsString('id="button-remove-picture"', (string) $this->getHttp()->get("/views/teams/$teamId")->getBody());

        //--- Its owner: removed
        $this->assertSame(204, $this->getHttp()->delete("/api/teams/$teamId/picture")->getStatusCode());
        $this->assertFileDoesNotExist($folder . $name);
        $this->assertNull($db->query("SELECT picture_name FROM team WHERE team_id = $teamId")->fetchColumn() ?: null);
        $page = (string) $this->getHttp()->get("/views/teams/$teamId")->getBody();
        $this->assertStringNotContainsString('team-picture-preview', $page);
        $this->assertStringNotContainsString('id="button-remove-picture"', $page);
        $this->assertStringEndsWith(Env::getDefaultOgImage('en'), $ogImage(), "The vote link: SmileAgile's image");

        //--- No picture: nothing to do
        $this->assertSame(204, $this->getHttp()->delete("/api/teams/$teamId/picture")->getStatusCode());
    }

    /**
     * Another user (not an owner, not an administrator): refused (403), the picture kept
     */
    #[Test]
    public function removeRefusedToAnotherUser(): void
    {
        $this->userId = 2;
        $teamId = $this->team('refused');
        $name = $teamId . '_' . bin2hex(random_bytes(8)) . '.png';
        $file = dirname(__DIR__, 2) . '/public/assets/images/teams/' . $name;
        file_put_contents($file, self::png(1200, 630));
        Env::getDb()->prepare('UPDATE team SET picture_name = ? WHERE team_id = ?')->execute([$name, $teamId]);

        $this->assertSame(403, $this->getHttp()->delete("/api/teams/$teamId/picture", ['http_errors' => false])->getStatusCode());
        $this->assertFileExists($file);
        $this->assertSame($name, Env::getDb()->query("SELECT picture_name FROM team WHERE team_id = $teamId")->fetchColumn());
    }

    /**
     * Deleting a team (outside production) deletes its picture
     */
    #[Test]
    public function deletedWithItsTeam(): void
    {
        $teamId = $this->team('deleted');
        $response = $this->upload($teamId, self::png(1200, 630));
        $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());
        $name = json_decode((string) $response->getBody(), true)['picture_name'];
        $this->assertFileExists(dirname(__DIR__, 2) . '/public/assets/images/teams/' . $name);

        $this->assertSame(204, $this->getHttp()->delete("/api/teams/$teamId")->getStatusCode());
        $this->assertFalse(Env::getDb()->query("SELECT 1 FROM team WHERE team_id = $teamId")->fetchColumn());
        $this->assertFileDoesNotExist(dirname(__DIR__, 2) . '/public/assets/images/teams/' . $name);
    }

}
