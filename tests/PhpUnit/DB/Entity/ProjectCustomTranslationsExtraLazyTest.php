<?php

declare(strict_types=1);

namespace Tests\PhpUnit\DB\Entity;

use App\DB\Entity\Project\Project;
use App\DB\Entity\User\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\PersistentCollection;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * @internal
 */
#[CoversClass(Project::class)]
final class ProjectCustomTranslationsExtraLazyTest extends KernelTestCase
{
  public function testCustomTranslationsCountWithoutInitializing(): void
  {
    $entity_manager = self::getContainer()->get(EntityManagerInterface::class);
    $this->assertInstanceOf(EntityManagerInterface::class, $entity_manager);
    $connection = $entity_manager->getConnection();
    $connection->beginTransaction();

    try {
      $prefix = 'extra-lazy-ct-'.bin2hex(random_bytes(6));
      $user = new User();
      $user->setUsername($prefix);
      $user->setEmail($prefix.'@localhost.org');
      $user->setPassword('hash');
      $user->setEnabled(true);
      $entity_manager->persist($user);

      $project = new Project();
      $project->setUser($user);
      $project->setName('Extra Lazy Custom Translations');
      $project->setCatrobatVersionName('1.0');
      $project->setLanguageVersion('0.99');
      $project->setUploadIp('127.0.0.1');
      $project->setFilesize(1);
      $project->setVisible(true);
      $project->setUploadLanguage('en');
      $project->setUploadedAt(new \DateTime());
      $entity_manager->persist($project);

      $entity_manager->flush();

      $project_id = $project->getId();
      $this->assertIsString($project_id);

      $entity_manager->clear();

      $reloaded = $entity_manager->find(Project::class, $project_id);
      $this->assertInstanceOf(Project::class, $reloaded);

      $custom_translations = $reloaded->getCustomTranslations();
      $this->assertInstanceOf(PersistentCollection::class, $custom_translations);
      $this->assertFalse($custom_translations->isInitialized());
      $this->assertCount(0, $custom_translations);
      $this->assertFalse($custom_translations->isInitialized());
    } finally {
      $connection->rollBack();
      $entity_manager->clear();
    }
  }
}
