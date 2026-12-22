jQuery(function($){
			function mdwgrToggleRuleRows(){
				var type = $('#mdwgr_condition_type').val();
				// Hidden condition inputs must not block HTML validation or be submitted.
                $('tr[class*="mdwgr-row-"]').hide().find(':input').prop('disabled', true);
				$('.mdwgr-row-' + type).show().find(':input').prop('disabled', false);
			}
			$('#mdwgr_condition_type').on('change', mdwgrToggleRuleRows);
			mdwgrToggleRuleRows();
		});
jQuery(function($){
			function mdwgrToggleGiftFields(){
				var type = $('#discount_type').val();
				$('.mdwgr-gift-fields, .mdwgr-extra-discount-fields').toggle(type === 'mdwgr_gift');
			}
			$('#discount_type').on('change', mdwgrToggleGiftFields);
			mdwgrToggleGiftFields();

			$('#_mdwgr_also_discount').on('change', function(){
				$('.mdwgr-extra-discount-row').toggle($(this).is(':checked'));
			});
			$('#_mdwgr_new_customers_only').on('change', function(){
				$('.mdwgr-new-customer-mode-row').toggle($(this).is(':checked'));
			});
		});
