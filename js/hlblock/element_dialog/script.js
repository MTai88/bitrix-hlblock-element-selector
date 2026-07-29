(function() {
	'use strict';

	if (typeof BX === 'undefined')
	{
		return;
	}

	BX.namespace('BX.HlblockElementDialog');

	BX.HlblockElementDialog.instances = BX.HlblockElementDialog.instances || {};

	BX.HlblockElementDialog.Selector = function(params)
	{
		this.params = BX.type.isPlainObject(params) ? params : {};
		this.fieldName = String(this.params.fieldName || '');
		this.value = BX.type.isArray(this.params.value) ? this.params.value.map(Number).filter(function(id) {
			return id > 0;
		}) : [];
		this.isMultiple = this.params.isMultiple === true;
		this.highloadblockId = parseInt(this.params.highloadblockId, 10) || 0;
		this.titleField = String(this.params.titleField || 'ID');
		this.valueField = String(this.params.valueField || 'ID');
		this.orderField = String(this.params.orderField || 'ID');
		this.entityId = String(this.params.entityId || 'highloadblock-element');
		this.context = String(this.params.context || 'HLBLOCK_EL_DIALOG');
		this.isFilter = this.params.isFilter === true;

		this.tagSelector = null;
		this.hiddenInputsContainer = null;
		this.tagSelectorContainer = null;
		this.rootNode = null;
	};

	BX.HlblockElementDialog.Selector.prototype.renderTo = function(node)
	{
		if (!node || this.fieldName === '' || this.highloadblockId <= 0)
		{
			return;
		}

		this.rootNode = node;
		BX.cleanNode(node);

		this.hiddenInputsContainer = BX.create('span');
		this.tagSelectorContainer = BX.create('span', {
			attrs: {
				className: this.isFilter ? 'hes-dialog-filter-selector' : ''
			}
		});
		node.appendChild(this.hiddenInputsContainer);
		node.appendChild(this.tagSelectorContainer);

		this.renderHiddenInputs();
		this.renderTagSelector();

		BX.HlblockElementDialog.instances[this.fieldName] = this;

		if (this.isFilter && !BX.HlblockElementDialog._filterClearBound)
		{
			BX.HlblockElementDialog._filterClearBound = true;
			BX.addCustomEvent(window, 'onBeforeAdminFilterClear', function() {
				Object.keys(BX.HlblockElementDialog.instances).forEach(function(key) {
					var instance = BX.HlblockElementDialog.instances[key];
					if (instance && instance.isFilter)
					{
						instance.clear();
					}
				});
			});
		}
	};

	BX.HlblockElementDialog.Selector.prototype.clear = function()
	{
		this.value = [];
		if (this.tagSelector)
		{
			this.tagSelector.removeTags();
			var dialog = this.tagSelector.getDialog();
			if (dialog)
			{
				dialog.deselectAll();
			}
		}
		this.renderHiddenInputs();
	};

	BX.HlblockElementDialog.Selector.prototype.renderHiddenInputs = function()
	{
		if (!this.hiddenInputsContainer)
		{
			return;
		}

		BX.cleanNode(this.hiddenInputsContainer);

		var fieldName = this.isMultiple ? (this.fieldName + '[]') : this.fieldName;
		var values = this.value.length ? this.value : [null];

		values.forEach(function(value) {
			this.hiddenInputsContainer.appendChild(BX.create('input', {
				attrs: {
					type: 'hidden',
					name: fieldName,
					value: value === null ? '' : String(value)
				}
			}));
		}, this);
	};

	BX.HlblockElementDialog.Selector.prototype.renderTagSelector = function()
	{
		if (!BX.UI || !BX.UI.EntitySelector || !BX.UI.EntitySelector.TagSelector)
		{
			return;
		}

		var TagSelector = BX.UI.EntitySelector.TagSelector;
		var self = this;

		this.tagSelector = new TagSelector({
			multiple: this.isMultiple,
			dialogOptions: {
				context: this.context,
				preselectedItems: this.getPreselectedItems(),
				enableSearch: true,
				dropdownMode: false,
				entities: [
					{
						id: this.entityId,
						dynamicLoad: true,
						dynamicSearch: true,
						options: {
							highloadblockId: this.highloadblockId,
							valueField: this.valueField,
							titleField: this.titleField,
							orderField: this.orderField
						}
					}
				],
				popupOptions: {
					// Filter table can clip overflow; keep dialog on body above admin UI
					targetContainer: document.body,
					zIndexOptions: {
						alwaysOnTop: true
					}
				},
				events: {
					'Item:onSelect': function() {
						self.onChange();
					},
					'Item:onDeselect': function() {
						self.onChange();
					}
				}
			}
		});

		this.tagSelector.renderTo(this.tagSelectorContainer);
	};

	BX.HlblockElementDialog.Selector.prototype.getPreselectedItems = function()
	{
		var entityId = this.entityId;

		return this.value.map(function(id) {
			return [entityId, id];
		});
	};

	BX.HlblockElementDialog.Selector.prototype.onChange = function()
	{
		if (!this.tagSelector)
		{
			return;
		}

		var selectedItems = this.tagSelector.getDialog().getSelectedItems();
		var values = [];

		selectedItems.forEach(function(item) {
			var id = parseInt(item.getId(), 10);
			if (id > 0)
			{
				values.push(id);
			}
		});

		this.value = values;
		this.renderHiddenInputs();
	};
})();
