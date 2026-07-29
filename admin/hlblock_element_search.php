<?php

/** @global CMain $APPLICATION */
/** @global CUser $USER */
/** @global CUserTypeManager $USER_FIELD_MANAGER */

use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use HlblockElementSelector\UserField\HlElementHelper;

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

Loc::loadMessages(__FILE__);

if (!$USER->IsAuthorized())
{
	$APPLICATION->AuthForm(Loc::getMessage('HES_SEARCH_ACCESS_DENIED'));
}

if (!Loader::includeModule('hlblock.element.selector') || !Loader::includeModule('highloadblock'))
{
	require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_popup_admin.php';
	ShowError(Loc::getMessage('HES_SEARCH_MODULE_ERROR'));
	require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_popup_admin.php';
	die();
}

$reloadParams = [];

$tableId = '';
if (isset($_GET['tableId']))
{
	$tableId = preg_replace('/[^a-zA-Z0-9_:\\[\\]]/', '', (string)$_GET['tableId']);
}
if ($tableId !== '')
{
	$reloadParams['tableId'] = $tableId;
}

$n = '';
if (isset($_GET['n']))
{
	$n = preg_replace('/[^a-zA-Z0-9_:\\[\\]]/', '', (string)$_GET['n']);
}
if ($n !== '')
{
	$reloadParams['n'] = $n;
}

$k = '';
if (isset($_GET['k']))
{
	$k = preg_replace('/[^a-zA-Z0-9_:]/', '', (string)$_GET['k']);
}
if ($k !== '')
{
	$reloadParams['k'] = $k;
}

$lookup = '';
if (isset($_GET['lookup']))
{
	$lookup = preg_replace('/[^a-zA-Z0-9_:]/', '', (string)$_GET['lookup']);
}
if ($lookup !== '')
{
	$reloadParams['lookup'] = $lookup;
}

$m = (isset($_GET['m']) && $_GET['m'] === 'y');
if ($m)
{
	$reloadParams['m'] = 'y';
}

$hlblockId = (int)($_GET['HLBLOCK_ID'] ?? 0);
$hlfieldId = (int)($_GET['HLFIELD_ID'] ?? 0);
$reloadParams['HLBLOCK_ID'] = $hlblockId;
$reloadParams['HLFIELD_ID'] = $hlfieldId;

$reloadUrl = $APPLICATION->GetCurPage() . '?lang=' . LANGUAGE_ID;
foreach ($reloadParams as $key => $value)
{
	$reloadUrl .= '&' . $key . '=' . rawurlencode((string)$value);
}

$sTableID = 'tbl_hlblock_el_search' . md5($tableId !== '' ? $tableId : $n . '_' . $hlblockId);

$hlblock = $hlblockId > 0 ? HighloadBlockTable::getById($hlblockId)->fetch() : false;
if (!$hlblock)
{
	require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_popup_admin.php';
	ShowError(Loc::getMessage('HES_SEARCH_HLBLOCK_ERROR'));
	require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_popup_admin.php';
	die();
}

$ufEntityId = 'HLBLOCK_' . $hlblock['ID'];
$titleField = HlElementHelper::resolveTitleFieldCode($hlblockId, $hlfieldId);
$entity = HighloadBlockTable::compileEntity($hlblock);
$fields = $entity->getScalarFields();
if ($titleField === '' || !isset($fields[$titleField]))
{
	$titleField = 'ID';
}

$APPLICATION->SetTitle(Loc::getMessage('HES_SEARCH_TITLE') . ': ' . $hlblock['NAME']);

$oSort = new CAdminSorting($sTableID, 'ID', 'ASC');
$lAdmin = new CAdminList($sTableID, $oSort);

$arHeaders = [
	[
		'id' => 'ID',
		'content' => Loc::getMessage('HES_SEARCH_COL_ID'),
		'sort' => 'ID',
		'default' => true,
	],
];
$USER_FIELD_MANAGER->AdminListAddHeaders($ufEntityId, $arHeaders);
foreach ($arHeaders as &$arHeader)
{
	$arHeader['default'] = true;
}
unset($arHeader);
$lAdmin->AddHeaders($arHeaders);

$by = mb_strtoupper((string)$oSort->getField());
$order = mb_strtoupper((string)$oSort->getOrder());
$visibleColumns = $lAdmin->GetVisibleHeaderColumns();
if (!in_array($by, $visibleColumns, true) && !isset($fields[$by]))
{
	$by = 'ID';
}
if ($order !== 'DESC')
{
	$order = 'ASC';
}
$getListOrder = [$by => $order];
if ($by !== 'ID')
{
	$getListOrder['ID'] = 'ASC';
}

// Filter — same as highloadblock_rows_list.php for this HL entity
$filterFields = ['find_id'];
$filterValues = [];
$filterTitles = ['ID'];

$USER_FIELD_MANAGER->AdminListAddFilterFields($ufEntityId, $filterFields);
$lAdmin->InitFilter($filterFields);

$find_id = (int)($find_id ?? 0);
if ($find_id > 0)
{
	$filterValues['ID'] = $find_id;
}

$USER_FIELD_MANAGER->AdminListAddFilter($ufEntityId, $filterValues);
$USER_FIELD_MANAGER->AddFindFields($ufEntityId, $filterTitles);

$adminFilter = new CAdminFilter(
	$sTableID . '_filter_id',
	$filterTitles
);

$select = ['ID'];
foreach ($visibleColumns as $column)
{
	if ($column !== 'ID' && isset($fields[$column]))
	{
		$select[] = $column;
	}
}
if ($titleField !== 'ID' && !in_array($titleField, $select, true) && isset($fields[$titleField]))
{
	$select[] = $titleField;
}
$select = array_values(array_unique($select));

$dataClass = $entity->getDataClass();
$getListParams = [
	'select' => $select,
	'filter' => $filterValues,
	'order' => $getListOrder,
];

$usePageNavigation = true;
$navyParams = CDBResult::GetNavParams(CAdminResult::GetNavSize($sTableID));
if ($navyParams['SHOW_ALL'])
{
	$usePageNavigation = false;
}
else
{
	$getListParams['limit'] = (int)$navyParams['SIZEN'];
	$getListParams['offset'] = (int)$navyParams['SIZEN'] * ((int)$navyParams['PAGEN'] - 1);
}

$totalCount = 0;
$totalPages = 0;
if ($usePageNavigation)
{
	$totalCount = (int)$dataClass::getCount($filterValues);
	if ($totalCount > 0)
	{
		$totalPages = (int)ceil($totalCount / (int)$navyParams['SIZEN']);
		if ((int)$navyParams['PAGEN'] > $totalPages)
		{
			$navyParams['PAGEN'] = $totalPages;
		}
		$getListParams['limit'] = (int)$navyParams['SIZEN'];
		$getListParams['offset'] = (int)$navyParams['SIZEN'] * ((int)$navyParams['PAGEN'] - 1);
	}
	else
	{
		$navyParams['PAGEN'] = 1;
		$getListParams['limit'] = (int)$navyParams['SIZEN'];
		$getListParams['offset'] = 0;
	}
}

$rsData = new CAdminResult($dataClass::getList($getListParams), $sTableID);
if ($usePageNavigation)
{
	$rsData->NavStart($getListParams['limit'], $navyParams['SHOW_ALL'], $navyParams['PAGEN']);
	$rsData->NavRecordCount = $totalCount;
	$rsData->NavPageCount = $totalPages;
	$rsData->NavPageNomer = (int)$navyParams['PAGEN'];
}
else
{
	$rsData->NavStart();
}

$lAdmin->NavText($rsData->GetNavPrint(''));

while ($arRes = $rsData->NavNext(false))
{
	$id = (int)$arRes['ID'];
	if ($titleField === 'ID')
	{
		$title = (string)$id;
	}
	else
	{
		$title = trim((string)($arRes[$titleField] ?? ''));
		if ($title === '')
		{
			$title = (string)$id;
		}
	}

	$selectAction = 'javascript:SelEl(\'' . CUtil::JSEscape((string)$id) . '\', \''
		. htmlspecialcharsbx(CUtil::JSEscape($title), ENT_QUOTES) . '\')';

	$row =& $lAdmin->AddRow(
		$id,
		$arRes,
		$selectAction,
		Loc::getMessage('HES_SEARCH_SELECT')
	);
	$row->AddViewField(
		'ID',
		(string)$id
		. '<input type="hidden" id="index_' . $id . '" value="' . $id . '">'
		. '<div style="display:none" id="name_' . $id . '">' . htmlspecialcharsbx($title) . '</div>'
	);
	$USER_FIELD_MANAGER->AddUserFields($ufEntityId, $arRes, $row);

	$row->AddActions([
		[
			'DEFAULT' => 'Y',
			'TEXT' => Loc::getMessage('HES_SEARCH_SELECT'),
			'ACTION' => 'javascript:SelEl(\'' . CUtil::JSEscape((string)$id) . '\', \''
				. htmlspecialcharsbx(htmlspecialcharsbx(CUtil::JSEscape($title), ENT_QUOTES)) . '\')',
		],
	]);
}
unset($row);

$lAdmin->AddAdminContextMenu([], false);
$lAdmin->CheckListMode();

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_popup_admin.php';
?>
<form name="find_form" method="get" action="<?= htmlspecialcharsbx($APPLICATION->GetCurPage()) ?>">
	<input type="hidden" name="lang" value="<?= LANGUAGE_ID ?>">
	<?php foreach ($reloadParams as $key => $value): ?>
		<input type="hidden" name="<?= htmlspecialcharsbx($key) ?>" value="<?= htmlspecialcharsbx((string)$value) ?>">
	<?php endforeach; ?>
	<?php
	$adminFilter->Begin();
	?>
	<tr>
		<td><?= Loc::getMessage('HES_SEARCH_FILTER_ID') ?></td>
		<td><input type="text" name="find_id" size="47" value="<?= htmlspecialcharsbx($find_id > 0 ? (string)$find_id : '') ?>"></td>
	</tr>
	<?php
	$USER_FIELD_MANAGER->AdminListShowFilter($ufEntityId);
	$adminFilter->Buttons([
		'table_id' => $sTableID,
		'url' => $reloadUrl,
		'form' => 'find_form',
	]);
	$adminFilter->End();
	?>
</form>
<script>
function SelEl(id, name)
{
	var el;
	<?php if ($lookup !== ''): ?>
		<?php if ($m): ?>
	window.opener.<?= $lookup ?>.AddValue(id);
		<?php else: ?>
	window.opener.<?= $lookup ?>.AddValue(id);
	window.close();
		<?php endif; ?>
	<?php elseif ($m): ?>
	window.opener.InS<?= md5($n) ?>(id, name);
	<?php else: ?>
	el = window.opener.document.getElementById('<?= CUtil::JSEscape($n) ?>[<?= CUtil::JSEscape($k) ?>]');
	if (!el)
	{
		el = window.opener.document.getElementById('<?= CUtil::JSEscape($n) ?>');
	}
	if (el)
	{
		el.value = id;
		if (window.opener.BX)
		{
			window.opener.BX.fireEvent(el, 'change');
		}
	}
	el = window.opener.document.getElementById('sp_<?= md5($n) ?>_<?= CUtil::JSEscape($k) ?>');
	if (!el)
	{
		el = window.opener.document.getElementById('sp_<?= CUtil::JSEscape($n) ?>');
	}
	if (el)
	{
		el.innerHTML = name;
	}
	window.close();
	<?php endif; ?>
}
</script>
<?php
$lAdmin->DisplayList();

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_popup_admin.php';
