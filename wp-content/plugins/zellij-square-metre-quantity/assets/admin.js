jQuery(function ($) {
  const $options = $(".zellij-sqm-options");
  if (!$options.length) return;

  $options.sortable({
    handle: ".dashicons-menu",
    axis: "y",
  });

  function addOption(value = "") {
    const index = Number($options.attr("data-next-index") || 0);
    $options.attr("data-next-index", String(index + 1));
    $options.append(`
      <div class="zellij-sqm-option">
        <span class="dashicons dashicons-menu" aria-hidden="true"></span>
        <input type="number" name="zellij_sqm_options[${index}]" value="${value}" min="1" max="999" step="1" aria-label="Square metre quantity">
        <span>m²</span>
        <button type="button" class="button-link-delete zellij-sqm-remove">Remove</button>
      </div>
    `);
  }

  $(document).on("click", ".zellij-sqm-add", function () {
    addOption();
    $options.children().last().find("input").trigger("focus");
  });

  $(document).on("click", ".zellij-sqm-remove", function () {
    $(this).closest(".zellij-sqm-option").remove();
  });

  $(document).on("click", ".zellij-sqm-generate", function () {
    const minimum = Math.max(1, Number($("#_zellij_sqm_min").val()) || 1);
    const maximum = Math.min(999, Math.max(minimum, Number($("#_zellij_sqm_max").val()) || 20));
    $options.empty();
    for (let value = minimum; value <= maximum && value < minimum + 100; value += 1) {
      addOption(value);
    }
  });
});

