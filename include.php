<?php

if (!class_exists(\Bitrix\Main\Loader::class))
{
	return;
}

\Bitrix\Main\Loader::registerNamespace(
	'HlblockElementSelector',
	__DIR__ . '/lib'
);
