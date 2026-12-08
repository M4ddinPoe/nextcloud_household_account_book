<?php

declare(strict_types=1);

namespace OCA\HouseholdAccountBook\Controller;

use OCA\HouseholdAccountBook\AppInfo\Application;
use OCP\App\IAppManager;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Response;
use OCP\AppFramework\Http\StreamResponse;
use OCP\IRequest;

class OcrLanguageController extends Controller {
	public const LANGUAGES = ['deu', 'eng'];
	private const CACHE_SECONDS = 30 * 24 * 60 * 60;

	public function __construct(
		IRequest $request,
		private IAppManager $appManager,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * Language data of the text recognition in the browser. Web servers set up for Nextcloud
	 * only deliver files with known extensions from app folders, and .gz is not one of them.
	 */
	#[NoAdminRequired]
	#[NoCSRFRequired]
	#[FrontpageRoute(verb: 'GET', url: '/ocr/{language}.traineddata.gz', requirements: ['language' => '[a-z]+'])]
	public function languageData(string $language): Response {
		$path = $this->appManager->getAppPath(Application::APP_ID) . '/js/ocr/' . $language . '.traineddata.gz';
		if (!in_array($language, self::LANGUAGES, true) || !is_file($path)) {
			return new Response(Http::STATUS_NOT_FOUND);
		}
		return new StreamResponse($path, Http::STATUS_OK, [
			'Content-Type' => 'application/gzip',
			'Cache-Control' => 'private, max-age=' . self::CACHE_SECONDS . ', immutable',
		]);
	}
}
