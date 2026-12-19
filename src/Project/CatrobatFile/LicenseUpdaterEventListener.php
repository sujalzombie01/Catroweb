<?php

declare(strict_types=1);

namespace App\Project\CatrobatFile;

use App\Project\Event\ProjectBeforeInsertEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: ProjectBeforeInsertEvent::class, method: 'onProjectBeforeInsert', priority: -1)]
class LicenseUpdaterEventListener
{
  final public const string MEDIA_LICENSE = 'https://developer.catrobat.org/ccbysa_v4';

  final public const string PROJECT_LICENSE = 'https://developer.catrobat.org/agpl_v3';

  public function onProjectBeforeInsert(ProjectBeforeInsertEvent $event): void
  {
    $this->update($event->getExtractedFile());
  }

  /**
   * @psalm-suppress UndefinedPropertyAssignment
   *
   * @throws \Exception
   */
  public function update(ExtractedCatrobatFile $file): void
  {
    $header = $file->getHeader();
    $header->mediaLicense = self::MEDIA_LICENSE;
    $header->programLicense = self::PROJECT_LICENSE;
    $file->saveProjectXmlProperties();
  }
}
