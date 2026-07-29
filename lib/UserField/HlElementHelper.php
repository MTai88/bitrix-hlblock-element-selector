<?php

namespace HlblockElementSelector\UserField;

use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Text\HtmlFilter;
use Bitrix\Main\UserFieldTable;

Loc::loadMessages(__FILE__);

class HlElementHelper
{
	public static function isHighloadblockLoaded(): bool
	{
		static $loaded = null;
		if ($loaded === null)
		{
			$loaded = Loader::includeModule('highloadblock');
		}

		return $loaded;
	}

	public static function prepareSettings(array $userField): array
	{
		$settings = is_array($userField['SETTINGS'] ?? null) ? $userField['SETTINGS'] : [];

		return [
			'HLBLOCK_ID' => (int)($settings['HLBLOCK_ID'] ?? 0),
			'HLFIELD_ID' => (int)($settings['HLFIELD_ID'] ?? 0),
		];
	}

	public static function getSettingsHtml(array $userField, array $htmlControl, bool $varsFromForm): string
	{
		if ($varsFromForm)
		{
			$hlblockId = (int)($_POST[$htmlControl['NAME']]['HLBLOCK_ID'] ?? 0);
			$hlfieldId = (int)($_POST[$htmlControl['NAME']]['HLFIELD_ID'] ?? 0);
		}
		else
		{
			$settings = static::prepareSettings($userField);
			$hlblockId = $settings['HLBLOCK_ID'];
			$hlfieldId = $settings['HLFIELD_ID'];
		}

		$name = htmlspecialcharsbx($htmlControl['NAME']);
		$list = static::getDropDownData();
		$uid = 'hes_' . md5($htmlControl['NAME'] . microtime(true));

		$html = '<tr><td>' . HtmlFilter::encode(Loc::getMessage('HES_UF_ENTITY')) . '</td><td>';
		$html .= '<select name="' . $name . '[HLBLOCK_ID]" id="' . $uid . '_hlblock" onchange="hesChangeFieldOnHlblockChanged_' . $uid . '(this)">';
		$html .= '<option value="">' . HtmlFilter::encode(Loc::getMessage('HES_UF_SEL_HLBLOCK')) . '</option>';

		foreach ($list as $blockId => $hlblockData)
		{
			$html .= '<option value="' . (int)$blockId . '"'
				. ((int)$blockId === $hlblockId ? ' selected' : '') . '>'
				. HtmlFilter::encode($hlblockData['name']) . '</option>';
		}

		$html .= '</select> &nbsp; ';
		$html .= '<select name="' . $name . '[HLFIELD_ID]" id="' . $uid . '_field">';
		$html .= '<option value="">' . HtmlFilter::encode(Loc::getMessage('HES_UF_SEL_HLBLOCK_FIELD')) . '</option>';

		if ($hlblockId > 0 && isset($list[$hlblockId]['fields']))
		{
			foreach ($list[$hlblockId]['fields'] as $fieldId => $fieldName)
			{
				$html .= '<option value="' . (int)$fieldId . '"'
					. ((int)$fieldId === $hlfieldId ? ' selected' : '') . '>'
					. HtmlFilter::encode($fieldName) . '</option>';
			}
		}

		$html .= '</select>';
		$html .= '
			<script>
				function hesChangeFieldOnHlblockChanged_' . $uid . '(hlSelect)
				{
					var list = ' . \CUtil::PhpToJSObject($list) . ';
					var fieldSelect = BX("' . $uid . '_field");
					for (var i = fieldSelect.length - 1; i >= 0; i--)
					{
						fieldSelect.remove(i);
					}
					fieldSelect.options.add(new Option('
						. \CUtil::PhpToJSObject(Loc::getMessage('HES_UF_SEL_HLBLOCK_FIELD'))
						. ', "", false, false));
					if (list[hlSelect.value])
					{
						for (var j in list[hlSelect.value]["fields"])
						{
							if (!list[hlSelect.value]["fields"].hasOwnProperty(j))
							{
								continue;
							}
							fieldSelect.options.add(new Option(list[hlSelect.value]["fields"][j], j, false, false));
						}
					}
				}
			</script>
		';
		$html .= '</td></tr>';

		return $html;
	}

	public static function getDropDownData(): array
	{
		global $USER_FIELD_MANAGER;

		if (!static::isHighloadblockLoaded())
		{
			return [];
		}

		$list = [];
		$hlblocks = HighloadBlockTable::getList(['order' => ['NAME' => 'ASC']])->fetchAll();

		foreach ($hlblocks as $hlblock)
		{
			$list[(int)$hlblock['ID']] = [
				'name' => $hlblock['NAME'],
				'fields' => [
					0 => 'ID',
				],
			];

			$userfields = $USER_FIELD_MANAGER->GetUserFields('HLBLOCK_' . $hlblock['ID'], 0, LANGUAGE_ID);
			foreach ($userfields as $userfield)
			{
				$fieldTitle = $userfield['LIST_COLUMN_LABEL'] !== ''
					? $userfield['LIST_COLUMN_LABEL']
					: $userfield['FIELD_NAME'];
				$list[(int)$hlblock['ID']]['fields'][(int)$userfield['ID']] = $fieldTitle;
			}
		}

		return $list;
	}

	public static function resolveTitleFieldCode(int $hlblockId, int $hlfieldId): string
	{
		if ($hlblockId <= 0 || $hlfieldId <= 0 || !static::isHighloadblockLoaded())
		{
			return 'ID';
		}

		$row = UserFieldTable::getList([
			'select' => ['FIELD_NAME'],
			'filter' => [
				'=ENTITY_ID' => HighloadBlockTable::compileEntityId($hlblockId),
				'=ID' => $hlfieldId,
			],
			'limit' => 1,
		])->fetch();

		if (!$row || (string)$row['FIELD_NAME'] === '')
		{
			return 'ID';
		}

		return (string)$row['FIELD_NAME'];
	}

	/**
	 * @param int[] $ids
	 * @return array<int, array{ID: int, TITLE: string}>
	 */
	public static function loadElementsByIds(int $hlblockId, string $titleField, array $ids): array
	{
		if ($hlblockId <= 0 || $ids === [] || !static::isHighloadblockLoaded())
		{
			return [];
		}

		$ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
		if ($ids === [])
		{
			return [];
		}

		$hlblock = HighloadBlockTable::getById($hlblockId)->fetch();
		if (!$hlblock)
		{
			return [];
		}

		$entity = HighloadBlockTable::compileEntity($hlblock);
		$fields = $entity->getScalarFields();
		if ($titleField === '' || !isset($fields[$titleField]))
		{
			$titleField = 'ID';
		}

		$select = ['ID'];
		if ($titleField !== 'ID')
		{
			$select['TITLE_RAW'] = $titleField;
		}

		$result = [];
		$dataClass = $entity->getDataClass();
		$iterator = $dataClass::getList([
			'select' => $select,
			'filter' => ['@ID' => $ids],
		]);

		while ($row = $iterator->fetch())
		{
			$id = (int)$row['ID'];
			if ($titleField === 'ID')
			{
				$title = (string)$id;
			}
			else
			{
				$title = trim((string)($row['TITLE_RAW'] ?? ''));
				if ($title === '')
				{
					$title = (string)$id;
				}
				$title .= ' [' . $id . ']';
			}

			$result[$id] = [
				'ID' => $id,
				'TITLE' => $title,
			];
		}

		return $result;
	}

	public static function formatValueLabel(array $userField, $value): string
	{
		$id = (int)$value;
		if ($id <= 0)
		{
			return '';
		}

		$settings = static::prepareSettings($userField);
		$titleField = static::resolveTitleFieldCode($settings['HLBLOCK_ID'], $settings['HLFIELD_ID']);
		$elements = static::loadElementsByIds($settings['HLBLOCK_ID'], $titleField, [$id]);

		return $elements[$id]['TITLE'] ?? (string)$id;
	}

	public static function getDbColumnType(): string
	{
		$connection = \Bitrix\Main\Application::getConnection();
		$helper = $connection->getSqlHelper();

		return $helper->getColumnTypeByField(new \Bitrix\Main\ORM\Fields\IntegerField('x'));
	}

	public static function checkFields(array $userField, $value): array
	{
		$errors = [];

		if ($userField['MANDATORY'] === 'Y')
		{
			$empty = $value === null || $value === '' || $value === false
				|| (is_array($value) && empty(array_filter($value, static fn($v) => (int)$v > 0)));

			if ($empty)
			{
				$errors[] = [
					'id' => $userField['FIELD_NAME'],
					'text' => Loc::getMessage('HES_UF_ERROR_MANDATORY', [
						'#FIELD_NAME#' => $userField['EDIT_FORM_LABEL'] ?: $userField['FIELD_NAME'],
					]),
				];
			}
		}

		return $errors;
	}

	public static function normalizeIds($value): array
	{
		if (!is_array($value))
		{
			$value = [$value];
		}

		$result = [];
		foreach ($value as $item)
		{
			$id = (int)$item;
			if ($id > 0)
			{
				$result[] = $id;
			}
		}

		return array_values(array_unique($result));
	}

	public static function getViewHtml(array $userField, array $htmlControl): string
	{
		$ids = static::normalizeIds($htmlControl['VALUE'] ?? null);
		if ($ids === [])
		{
			return '&nbsp;';
		}

		$settings = static::prepareSettings($userField);
		$titleField = static::resolveTitleFieldCode($settings['HLBLOCK_ID'], $settings['HLFIELD_ID']);
		$elements = static::loadElementsByIds($settings['HLBLOCK_ID'], $titleField, $ids);

		$labels = [];
		foreach ($ids as $id)
		{
			$labels[] = HtmlFilter::encode($elements[$id]['TITLE'] ?? (string)$id);
		}

		return implode('<br>', $labels);
	}

	/**
	 * Filter meta for main.ui.filter (AdminListAddFilterFieldsV2).
	 */
	public static function getFilterData(array $userField, array $additionalParameters): array
	{
		$settings = static::prepareSettings($userField);
		$hlblockId = $settings['HLBLOCK_ID'];
		$titleField = static::resolveTitleFieldCode($hlblockId, $settings['HLFIELD_ID']);

		$result = [
			'id' => $additionalParameters['ID'],
			'name' => $additionalParameters['NAME'],
			'type' => 'number',
			'filterable' => '',
		];

		if ($hlblockId <= 0 || !static::isHighloadblockLoaded())
		{
			return $result;
		}

		$result['type'] = 'entity_selector';
		$result['params'] = [
			'multiple' => 'Y',
			'dialogOptions' => [
				'entities' => [
					[
						'id' => \Bitrix\Highloadblock\Integration\UI\EntitySelector\ElementProvider::ENTITY_ID,
						'dynamicLoad' => true,
						'dynamicSearch' => true,
						'options' => [
							'highloadblockId' => $hlblockId,
							'valueField' => 'ID',
							'titleField' => $titleField,
							'orderField' => 'ID',
						],
					],
				],
				'searchOptions' => [
					'allowCreateItem' => false,
				],
			],
		];

		return $result;
	}

	public static function normalizeFilterValue($value): array
	{
		if (is_array($value))
		{
			return static::normalizeIds($value);
		}

		$value = html_entity_decode((string)$value, ENT_QUOTES | ENT_HTML401);
		$id = (int)$value;

		return $id > 0 ? [$id] : [];
	}

	/**
	 * Classic CAdminFilter control: short ID input + search popup.
	 * Pre-wrapped with adm-filter-alignment so AdminFilter does not reflow/clip it.
	 */
	public static function getAdminFilterHtml(array $userField, array $htmlControl): string
	{
		$settings = static::prepareSettings($userField);
		$hlblockId = $settings['HLBLOCK_ID'];
		$hlfieldId = $settings['HLFIELD_ID'];
		$fieldName = (string)($htmlControl['NAME'] ?? '');

		if ($hlblockId <= 0 || $fieldName === '')
		{
			return HtmlFilter::encode(Loc::getMessage('HES_UF_FILTER_NO_HLBLOCK'));
		}

		$values = static::normalizeFilterValue($htmlControl['VALUE'] ?? null);
		$value = (int)($values[0] ?? 0);
		$titleField = static::resolveTitleFieldCode($hlblockId, $hlfieldId);
		$elements = static::loadElementsByIds($hlblockId, $titleField, $value > 0 ? [$value] : []);
		$title = $value > 0 ? ($elements[$value]['TITLE'] ?? '') : '';

		$selfFolderUrl = defined('SELF_FOLDER_URL') ? SELF_FOLDER_URL : '/bitrix/admin/';
		$windowTableId = 'hlblock-el-filter-' . (int)($userField['ID'] ?? 0) . '-' . $hlblockId;
		$inputId = $fieldName;
		$spanId = 'sp_' . $fieldName;

		$searchUrl = $selfFolderUrl . 'hlblock_element_search.php?lang=' . LANGUAGE_ID
			. '&HLBLOCK_ID=' . $hlblockId
			. '&HLFIELD_ID=' . $hlfieldId
			. '&n=' . rawurlencode($fieldName)
			. '&k='
			. '&tableId=' . rawurlencode($windowTableId);

		$inputIdJs = \CUtil::JSEscape($inputId);
		$spanIdJs = \CUtil::JSEscape($spanId);

		return '
<div class="adm-filter-alignment">
	<div class="adm-filter-box-sizing hes-admin-filter-control">
		<div class="adm-input-wrap hes-admin-filter-input-wrap">
			<input class="adm-input" type="text" name="' . HtmlFilter::encode($fieldName) . '" id="'
			. HtmlFilter::encode($inputId) . '" value="' . ($value > 0 ? $value : '')
			. '" size="8" autocomplete="off">
		</div>
		<input type="button" value="..." title="'
			. HtmlFilter::encode(Loc::getMessage('HES_UF_FILTER_SELECT')) . '" onclick="jsUtils.OpenWindow(\''
			. \CUtil::JSEscape($searchUrl) . '\', 900, 700);">
		<span class="hes-admin-filter-label" id="' . HtmlFilter::encode($spanId) . '">'
			. HtmlFilter::encode($title) . '</span>
	</div>
</div>
<style>
.hes-admin-filter-control{align-items:center;flex-wrap:nowrap;padding-left:12px;box-sizing:border-box;}
.hes-admin-filter-control .hes-admin-filter-input-wrap{
	flex:0 0 90px !important;-webkit-flex:0 0 90px !important;
	max-width:90px;min-width:90px;margin:0 8px 0 0 !important;padding:0 !important;
}
.hes-admin-filter-control .hes-admin-filter-input-wrap .adm-input{width:90px !important;}
.hes-admin-filter-control .hes-admin-filter-label{margin-left:8px;white-space:nowrap;}
.adm-filter-item-center:has(.hes-admin-filter-control){overflow:visible;}
</style>
<script>
BX.ready(function(){
	var clearHesFilterField = function(){
		var input = BX("' . $inputIdJs . '");
		if (input) { input.value = ""; }
		var label = BX("' . $spanIdJs . '");
		if (label) { label.innerHTML = ""; }
	};
	BX.addCustomEvent(window, "onBeforeAdminFilterClear", clearHesFilterField);
});
</script>';
	}
}
