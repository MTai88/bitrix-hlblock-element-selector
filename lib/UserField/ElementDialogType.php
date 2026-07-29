<?php

namespace HlblockElementSelector\UserField;

use Bitrix\Highloadblock\Integration\UI\EntitySelector\ElementProvider;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Page\Asset;
use Bitrix\Main\Text\HtmlFilter;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

Loc::loadMessages(__FILE__);

class ElementDialogType
{
	public const USER_TYPE_ID = 'hlblock_el_dialog';
	public const SCRIPT_PATH = '/local/js/hlblock/element_dialog/script.js';

	public static function getUserTypeDescription(): array
	{
		return [
			'USER_TYPE_ID' => self::USER_TYPE_ID,
			'CLASS_NAME' => self::class,
			'DESCRIPTION' => Loc::getMessage('HES_UF_DIALOG_DESCRIPTION'),
			'BASE_TYPE' => \CUserTypeManager::BASE_TYPE_INT,
		];
	}

	public static function getDbColumnType(): string
	{
		return HlElementHelper::getDbColumnType();
	}

	public static function prepareSettings(array $userField): array
	{
		return HlElementHelper::prepareSettings($userField);
	}

	public static function getSettingsHTML($userField, $htmlControl, $varsFromForm): string
	{
		return HlElementHelper::getSettingsHtml(
			is_array($userField) ? $userField : [],
			is_array($htmlControl) ? $htmlControl : ['NAME' => 'SETTINGS'],
			(bool)$varsFromForm
		);
	}

	public static function checkFields(array $userField, $value): array
	{
		return HlElementHelper::checkFields($userField, $value);
	}

	public static function getEditFormHTML($userField, $htmlControl): string
	{
		$value = HlElementHelper::normalizeIds($htmlControl['VALUE'] ?? null);
		$single = ($value[0] ?? null);

		return static::renderSelector($userField, (string)$htmlControl['NAME'], $single !== null ? [$single] : [], false);
	}

	public static function getEditFormHTMLMulty($userField, $htmlControl): string
	{
		$values = HlElementHelper::normalizeIds($htmlControl['VALUE'] ?? null);
		$fieldName = (string)$htmlControl['NAME'];
		if (str_ends_with($fieldName, '[]'))
		{
			$fieldName = substr($fieldName, 0, -2);
		}

		return static::renderSelector($userField, $fieldName, $values, true);
	}

	public static function getAdminListViewHTML($userField, $htmlControl): string
	{
		return HlElementHelper::getViewHtml($userField, $htmlControl);
	}

	public static function getAdminListViewHTMLMulty($userField, $htmlControl): string
	{
		return HlElementHelper::getViewHtml($userField, $htmlControl);
	}

	public static function getFilterHTML($userField, $htmlControl): string
	{
		$values = HlElementHelper::normalizeFilterValue($htmlControl['VALUE'] ?? null);

		return static::renderSelector(
			is_array($userField) ? $userField : [],
			(string)($htmlControl['NAME'] ?? ''),
			$values,
			false,
			true
		);
	}

	public static function getFilterData($userField, $additionalParameters): array
	{
		return HlElementHelper::getFilterData(
			is_array($userField) ? $userField : [],
			is_array($additionalParameters) ? $additionalParameters : []
		);
	}

	public static function getPublicView($userField, $additionalParameters = []): string
	{
		return HlElementHelper::getViewHtml($userField, [
			'VALUE' => $additionalParameters['VALUE'] ?? ($userField['VALUE'] ?? null),
		]);
	}

	public static function getPublicEdit($userField, $additionalParameters = []): string
	{
		$fieldName = (string)($additionalParameters['NAME'] ?? $userField['FIELD_NAME']);
		$values = HlElementHelper::normalizeIds($additionalParameters['VALUE'] ?? ($userField['VALUE'] ?? null));
		$multiple = ($userField['MULTIPLE'] ?? 'N') === 'Y';

		return static::renderSelector($userField, $fieldName, $values, $multiple);
	}

	protected static function renderSelector(
		array $userField,
		string $fieldName,
		array $values,
		bool $multiple,
		bool $isFilter = false
	): string
	{
		$settings = HlElementHelper::prepareSettings($userField);
		$hlblockId = $settings['HLBLOCK_ID'];
		$titleField = HlElementHelper::resolveTitleFieldCode($hlblockId, $settings['HLFIELD_ID']);

		if ($hlblockId <= 0)
		{
			return '<span class="hes-dialog-error">'
				. HtmlFilter::encode(Loc::getMessage('HES_UF_DIALOG_NO_HLBLOCK'))
				. '</span>';
		}

		Extension::load('ui.entity-selector');
		Asset::getInstance()->addJs(self::SCRIPT_PATH);

		$containerId = 'hes_dialog_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $fieldName) . '_' . mt_rand(1000, 9999);

		$params = Json::encode([
			'fieldName' => $fieldName,
			'value' => $values,
			'isMultiple' => $multiple,
			'isFilter' => $isFilter,
			'highloadblockId' => $hlblockId,
			'titleField' => $titleField,
			'valueField' => 'ID',
			'orderField' => 'ID',
			'entityId' => ElementProvider::ENTITY_ID,
			'context' => 'HLBLOCK_EL_DIALOG_' . $hlblockId . '_' . $fieldName,
		], JSON_UNESCAPED_UNICODE);

		$containerIdJs = \CUtil::JSEscape($containerId);
		$scriptSrc = self::SCRIPT_PATH . '?v=1.0.2';

		// Pre-wrap filter field so CAdminFilter skips innerHTML reflow that kills TagSelector.
		$openWrap = $isFilter
			? '<div class="adm-filter-alignment"><div class="adm-filter-box-sizing hes-dialog-filter-wrap">'
			: '';
		$closeWrap = $isFilter ? '</div></div>' : '';

		$style = $isFilter
			? '<style>
.hes-dialog-filter-wrap{overflow:visible;align-items:stretch;padding-left:12px;box-sizing:border-box;}
.hes-dialog-filter-wrap .hes-dialog-field{width:100%;max-width:420px;overflow:visible;}
.hes-dialog-filter-wrap .hes-dialog-filter-selector,
.hes-dialog-filter-wrap .ui-tag-selector-outer-container{width:100%;max-width:420px;box-sizing:border-box;}
.adm-filter-item-center:has(.hes-dialog-filter-wrap){overflow:visible;}
</style>'
			: '';

		return $openWrap
			. $style
			. '<div id="' . HtmlFilter::encode($containerId) . '" class="hes-dialog-field"></div>'
			. $closeWrap
			. '<script src="' . HtmlFilter::encode($scriptSrc) . '"></script>'
			. '<script>BX.ready(function(){'
			. 'var params=' . $params . ';'
			. 'var nodeId="' . $containerIdJs . '";'
			. 'var initSelector=function(){'
			. 'var tryInit=function(left){'
			. 'var node=BX(nodeId);'
			. 'if(!node){return;}'
			. 'if(node.getAttribute("data-hes-ready")==="Y"){return;}'
			. 'if(BX.UI&&BX.UI.EntitySelector&&BX.UI.EntitySelector.TagSelector'
			. '&&BX.HlblockElementDialog&&BX.HlblockElementDialog.Selector){'
			. 'node.setAttribute("data-hes-ready","Y");'
			. 'new BX.HlblockElementDialog.Selector(params).renderTo(node);'
			. 'return;'
			. '}'
			. 'if(left>0){setTimeout(function(){tryInit(left-1);},50);}'
			. '};'
			. 'if(BX.Runtime&&BX.Runtime.loadExtension){'
			. 'BX.Runtime.loadExtension("ui.entity-selector").then(function(){tryInit(100);},function(){tryInit(100);});'
			. '}else{tryInit(100);}'
			. '};'
			// Init after AdminFilter wraps rows (onAdminFilterInited), otherwise TagSelector dies.
			. 'if(params.isFilter){'
			. 'var started=false;'
			. 'var startOnce=function(){if(started){return;}started=true;initSelector();};'
			. 'BX.addCustomEvent(window,"onAdminFilterInited",startOnce);'
			. 'setTimeout(startOnce,300);'
			. '}else{initSelector();}'
			. '});</script>';
	}
}
