<?php

use Bitrix\Main\EventManager;
use Bitrix\Main\IO\Directory;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;
use HlblockElementSelector\UserField\ElementDialogType;
use HlblockElementSelector\UserField\ElementPopupType;

Loc::loadMessages(__FILE__);

class hlblock_element_selector extends CModule
{
	public $MODULE_ID = 'hlblock.element.selector';
	public $MODULE_VERSION;
	public $MODULE_VERSION_DATE;
	public $MODULE_NAME;
	public $MODULE_DESCRIPTION;
	public $PARTNER_NAME;
	public $PARTNER_URI;
	public $MODULE_GROUP_RIGHTS = 'R';

	public const EXTENSION_PUBLIC_DIR = 'hlblock/element_dialog';

	public function __construct()
	{
		$arModuleVersion = [];
		include __DIR__ . '/version.php';

		$this->MODULE_VERSION = $arModuleVersion['VERSION'];
		$this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
		$this->MODULE_NAME = Loc::getMessage('HES_MODULE_NAME');
		$this->MODULE_DESCRIPTION = Loc::getMessage('HES_MODULE_DESCRIPTION');
		$this->PARTNER_NAME = Loc::getMessage('HES_MODULE_PARTNER_NAME');
		$this->PARTNER_URI = (string)Loc::getMessage('HES_MODULE_PARTNER_URI');
	}

	public function DoInstall()
	{
		global $APPLICATION;

		if (!$this->checkRequirements())
		{
			$APPLICATION->ThrowException(Loc::getMessage('HES_MODULE_INSTALL_REQUIRE'));

			return false;
		}

		ModuleManager::registerModule($this->MODULE_ID);
		Loader::includeModule($this->MODULE_ID);
		$this->InstallFiles();
		$this->InstallEvents();

		return true;
	}

	public function DoUninstall()
	{
		$this->UnInstallEvents();
		$this->UnInstallFiles();
		ModuleManager::unRegisterModule($this->MODULE_ID);

		return true;
	}

	private function checkRequirements(): bool
	{
		foreach (['highloadblock', 'ui'] as $moduleId)
		{
			if (!Loader::includeModule($moduleId))
			{
				return false;
			}
		}

		return true;
	}

	public function InstallEvents()
	{
		$eventManager = EventManager::getInstance();

		$eventManager->registerEventHandler(
			'main',
			'OnUserTypeBuildList',
			$this->MODULE_ID,
			ElementDialogType::class,
			'getUserTypeDescription'
		);
		$eventManager->registerEventHandler(
			'main',
			'OnUserTypeBuildList',
			$this->MODULE_ID,
			ElementPopupType::class,
			'getUserTypeDescription'
		);

		return true;
	}

	public function UnInstallEvents()
	{
		$eventManager = EventManager::getInstance();

		$eventManager->unRegisterEventHandler(
			'main',
			'OnUserTypeBuildList',
			$this->MODULE_ID,
			ElementDialogType::class,
			'getUserTypeDescription'
		);
		$eventManager->unRegisterEventHandler(
			'main',
			'OnUserTypeBuildList',
			$this->MODULE_ID,
			ElementPopupType::class,
			'getUserTypeDescription'
		);

		return true;
	}

	public function InstallFiles()
	{
		$root = (string)$_SERVER['DOCUMENT_ROOT'];

		CopyDirFiles(
			$root . '/local/modules/' . $this->MODULE_ID . '/js',
			$root . '/local/js',
			true,
			true
		);

		CopyDirFiles(
			__DIR__ . '/admin',
			$root . '/bitrix/admin',
			true,
			true
		);

		return true;
	}

	public function UnInstallFiles()
	{
		$root = (string)$_SERVER['DOCUMENT_ROOT'];
		$publicPath = $root . '/local/js/' . self::EXTENSION_PUBLIC_DIR;

		if (is_dir($publicPath))
		{
			Directory::deleteDirectory($publicPath);
		}

		$adminFile = $root . '/bitrix/admin/hlblock_element_search.php';
		if (is_file($adminFile))
		{
			unlink($adminFile);
		}

		return true;
	}
}
