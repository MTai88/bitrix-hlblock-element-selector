<?php

namespace HlblockElementSelector\UserField;

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Text\HtmlFilter;

Loc::loadMessages(__FILE__);

class ElementPopupType
{
	public const USER_TYPE_ID = 'hlblock_el_popup';

	public static function getUserTypeDescription(): array
	{
		return [
			'USER_TYPE_ID' => self::USER_TYPE_ID,
			'CLASS_NAME' => self::class,
			'DESCRIPTION' => Loc::getMessage('HES_UF_POPUP_DESCRIPTION'),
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
		$value = (int)($htmlControl['VALUE'] ?? 0);
		$values = $value > 0 ? [$value] : [];

		return static::renderPopupInputs($userField, (string)$htmlControl['NAME'], $values, false);
	}

	public static function getEditFormHTMLMulty($userField, $htmlControl): string
	{
		$values = HlElementHelper::normalizeIds($htmlControl['VALUE'] ?? null);
		$fieldName = (string)$htmlControl['NAME'];
		if (str_ends_with($fieldName, '[]'))
		{
			$fieldName = substr($fieldName, 0, -2);
		}

		return static::renderPopupInputs($userField, $fieldName, $values, true);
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
		return HlElementHelper::getAdminFilterHtml(
			is_array($userField) ? $userField : [],
			is_array($htmlControl) ? $htmlControl : []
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

		return static::renderPopupInputs($userField, $fieldName, $values, $multiple);
	}

	protected static function renderPopupInputs(array $userField, string $fieldName, array $values, bool $multiple): string
	{
		$settings = HlElementHelper::prepareSettings($userField);
		$hlblockId = $settings['HLBLOCK_ID'];
		$hlfieldId = $settings['HLFIELD_ID'];

		if ($hlblockId <= 0)
		{
			return '<span class="hes-popup-error">'
				. HtmlFilter::encode(Loc::getMessage('HES_UF_POPUP_NO_HLBLOCK'))
				. '</span>';
		}

		$titleField = HlElementHelper::resolveTitleFieldCode($hlblockId, $hlfieldId);
		$elements = HlElementHelper::loadElementsByIds($hlblockId, $titleField, $values);

		$selfFolderUrl = defined('SELF_FOLDER_URL') ? SELF_FOLDER_URL : '/bitrix/admin/';
		$nameMd5 = md5($fieldName);
		$tableId = 'tb' . $nameMd5;
		$windowTableId = 'hlblock-el-' . (int)($userField['ID'] ?? 0) . '-' . $hlblockId
			. (str_starts_with($fieldName, 'find_') ? '-filter' : '');

		if (!$multiple)
		{
			$value = (int)($values[0] ?? 0);
			$title = $value > 0 ? ($elements[$value]['TITLE'] ?? '') : '';
			$searchUrl = $selfFolderUrl . 'hlblock_element_search.php?lang=' . LANGUAGE_ID
				. '&HLBLOCK_ID=' . $hlblockId
				. '&HLFIELD_ID=' . $hlfieldId
				. '&n=' . rawurlencode($fieldName)
				. '&k='
				. '&tableId=' . rawurlencode($windowTableId);

			return '<input name="' . HtmlFilter::encode($fieldName) . '" id="'
				. HtmlFilter::encode($fieldName) . '" value="' . ($value > 0 ? $value : '')
				. '" size="5" type="text">'
				. '<input type="button" value="..." onclick="jsUtils.OpenWindow(\''
				. \CUtil::JSEscape($searchUrl) . '\', 900, 700);">'
				. '&nbsp;<span id="sp_' . HtmlFilter::encode($fieldName) . '">'
				. HtmlFilter::encode($title) . '</span>';
		}

		$html = '<table cellpadding="0" cellspacing="0" border="0" class="nopadding" width="100%" id="'
			. HtmlFilter::encode($tableId) . '">';

		$index = 0;
		foreach ($values as $value)
		{
			$key = 'n' . $index;
			$title = $elements[$value]['TITLE'] ?? '';
			$html .= static::renderMultipleRow(
				$fieldName,
				$key,
				$value,
				$title,
				$hlblockId,
				$hlfieldId,
				$selfFolderUrl,
				$windowTableId,
				$nameMd5
			);
			$index++;
		}

		if ($values === [])
		{
			$key = 'n' . $index;
			$html .= static::renderMultipleRow(
				$fieldName,
				$key,
				0,
				'',
				$hlblockId,
				$hlfieldId,
				$selfFolderUrl,
				$windowTableId,
				$nameMd5
			);
			$index++;
		}

		$searchUrl = $selfFolderUrl . 'hlblock_element_search.php?lang=' . LANGUAGE_ID
			. '&HLBLOCK_ID=' . $hlblockId
			. '&HLFIELD_ID=' . $hlfieldId
			. '&n=' . rawurlencode($fieldName)
			. '&m=y'
			. '&k=n' . $index
			. '&tableId=' . rawurlencode($windowTableId);

		$html .= '<tr><td>'
			. '<input type="button" value="' . HtmlFilter::encode(Loc::getMessage('HES_UF_POPUP_ADD')) . '..." '
			. 'onclick="jsUtils.OpenWindow(\'' . \CUtil::JSEscape($searchUrl) . '\', 900, 700);">'
			. '</td></tr>';
		$html .= '</table>';

		$html .= '<script>'
			. 'var MV_' . $nameMd5 . ' = ' . (int)$index . ';'
			. 'function InS' . $nameMd5 . '(id, name){'
			. 'var oTbl=document.getElementById(\'' . \CUtil::JSEscape($tableId) . '\');'
			. 'if(!oTbl){return;}'
			. 'var cnt=MV_' . $nameMd5 . ';'
			. 'var oRow=oTbl.insertRow(oTbl.rows.length-1);'
			. 'var oCell=oRow.insertCell(-1);'
			. 'var searchUrl=\'' . \CUtil::JSEscape($selfFolderUrl . 'hlblock_element_search.php?lang=' . LANGUAGE_ID
				. '&HLBLOCK_ID=' . $hlblockId
				. '&HLFIELD_ID=' . $hlfieldId
				. '&n=' . rawurlencode($fieldName)
				. '&tableId=' . rawurlencode($windowTableId)) . '&k=n\'+cnt;'
			. 'oCell.innerHTML='
			. '\'<input name="' . \CUtil::JSEscape($fieldName) . '[n\'+cnt+\']" '
			. 'id="' . \CUtil::JSEscape($fieldName) . '[n\'+cnt+\']" value="\'+id+\'" size="5" type="text">\''
			. '+\'<input type="button" value="..." onclick="jsUtils.OpenWindow(\\\'\'+searchUrl+\'\\\', 900, 700);">\''
			. '+\'&nbsp;<span id="sp_' . $nameMd5 . '_n\'+cnt+\'">\'+BX.util.htmlspecialchars(name)+\'</span>\';'
			. 'MV_' . $nameMd5 . '=cnt+1;'
			. '}'
			. '</script>';

		return $html;
	}

	protected static function renderMultipleRow(
		string $fieldName,
		string $key,
		int $value,
		string $title,
		int $hlblockId,
		int $hlfieldId,
		string $selfFolderUrl,
		string $windowTableId,
		string $nameMd5
	): string {
		$inputName = HtmlFilter::encode($fieldName . '[' . $key . ']');
		$spanId = 'sp_' . $nameMd5 . '_' . $key;

		$searchUrl = $selfFolderUrl . 'hlblock_element_search.php?lang=' . LANGUAGE_ID
			. '&HLBLOCK_ID=' . $hlblockId
			. '&HLFIELD_ID=' . $hlfieldId
			. '&n=' . rawurlencode($fieldName)
			. '&k=' . rawurlencode($key)
			. '&tableId=' . rawurlencode($windowTableId);

		return '<tr><td>'
			. '<input name="' . $inputName . '" id="' . $inputName . '" value="'
			. ($value > 0 ? $value : '') . '" size="5" type="text">'
			. '<input type="button" value="..." onclick="jsUtils.OpenWindow(\''
			. \CUtil::JSEscape($searchUrl) . '\', 900, 700);">'
			. '&nbsp;<span id="' . HtmlFilter::encode($spanId) . '">'
			. HtmlFilter::encode($title) . '</span>'
			. '</td></tr>';
	}
}
