(function ($) {
  function selectMedia(container) {
    const frame = wp.media({
      title: "Choose image",
      button: { text: "Use this image" },
      multiple: false,
    });
    frame.on("select", function () {
      const attachment = frame.state().get("selection").first().toJSON();
      container.find(".zellij-media-id").val(attachment.id);
      container
        .find(".zellij-media-preview")
        .html('<img src="' + (attachment.sizes?.medium?.url || attachment.url) + '" alt="">');
      container.find(".zellij-media-remove").prop("hidden", false);
    });
    frame.open();
  }

  $(document).on("click", ".zellij-media-select", function () {
    selectMedia($(this).closest(".zellij-media-field"));
  });

  $(document).on("click", ".zellij-media-remove", function () {
    const container = $(this).closest(".zellij-media-field");
    container.find(".zellij-media-id").val("");
    container.find(".zellij-media-preview").html("<span>No image selected</span>");
    $(this).prop("hidden", true);
  });

  $(document).on("click", ".zellij-gallery-select", function () {
    const container = $(this).closest(".zellij-gallery-field");
    const frame = wp.media({
      title: "Choose gallery images",
      button: { text: "Use these images" },
      multiple: true,
    });
    frame.on("select", function () {
      const attachments = frame.state().get("selection").toJSON();
      container.find(".zellij-gallery-ids").val(
        attachments
          .map(function (item) {
            return item.id;
          })
          .join(","),
      );
      container.find(".zellij-gallery-preview").html(
        attachments
          .map(function (item) {
            return '<img src="' + (item.sizes?.thumbnail?.url || item.url) + '" alt="">';
          })
          .join(""),
      );
    });
    frame.open();
  });

  $(document).on("click", ".zellij-gallery-clear", function () {
    const container = $(this).closest(".zellij-gallery-field");
    container.find(".zellij-gallery-ids").val("");
    container.find(".zellij-gallery-preview").empty();
  });

  function control(name, field) {
    const wrapper = $('<div class="zellij-repeater-field">').attr("data-field-key", field.key);
    wrapper.append($("<label>").text(field.label));
    if (field.type === "textarea") {
      wrapper.append($('<textarea class="large-text" rows="4">').attr("name", name));
    } else if (field.type === "checkbox") {
      wrapper.append($('<input type="hidden" value="0">').attr("name", name));
      wrapper.append(
        $('<label><input type="checkbox" value="1" checked> Enabled</label>')
          .find("input")
          .attr("name", name)
          .end(),
      );
    } else if (field.type === "media") {
      wrapper.append(
        '<div class="zellij-media-field"><input type="hidden" class="zellij-media-id" value=""><div class="zellij-media-preview"><span>No image selected</span></div><p><button type="button" class="button zellij-media-select">Choose from Media Library</button> <button type="button" class="button-link-delete zellij-media-remove" hidden>Remove</button></p></div>',
      );
      wrapper.find(".zellij-media-id").attr("name", name);
    } else {
      const input = $("<input>")
        .attr({ name: name, type: field.type || "text" })
        .addClass(field.type === "color" ? "zellij-color-field" : "regular-text");
      if (field.min !== undefined) input.attr("min", field.min);
      if (field.max !== undefined) input.attr("max", field.max);
      wrapper.append(input);
    }
    return wrapper;
  }

  function renumber(repeater) {
    const base = repeater.data("name");
    repeater.find(".zellij-repeater-row").each(function (index) {
      $(this)
        .find(".zellij-item-number")
        .text(index + 1);
      $(this)
        .find(".zellij-repeater-field")
        .each(function () {
          const key = $(this).data("field-key");
          $(this)
            .find("input,textarea,select")
            .attr("name", base + "[" + index + "][" + key + "]");
        });
    });
  }

  $(document).on("click", ".zellij-repeater-add", function () {
    const repeater = $(this).closest(".zellij-repeater");
    const fieldsObject = repeater.data("fields");
    const fields = Object.keys(fieldsObject).map(function (key) {
      return Object.assign({ key: key }, fieldsObject[key]);
    });
    const row = $(
      '<div class="zellij-repeater-row"><div class="zellij-repeater-toolbar"><strong>Item <span class="zellij-item-number"></span></strong><span><button type="button" class="button-link zellij-move-up">↑ Up</button> <button type="button" class="button-link zellij-move-down">↓ Down</button> <button type="button" class="button-link-delete zellij-repeater-delete">Delete</button></span></div></div>',
    );
    fields.forEach(function (field) {
      row.append(control("", field));
    });
    repeater.find(".zellij-repeater-rows").append(row);
    renumber(repeater);
  });

  $(document).on("click", ".zellij-repeater-delete", function () {
    const repeater = $(this).closest(".zellij-repeater");
    $(this).closest(".zellij-repeater-row").remove();
    renumber(repeater);
  });

  $(document).on("click", ".zellij-move-up,.zellij-move-down", function () {
    const row = $(this).closest(".zellij-repeater-row");
    if ($(this).hasClass("zellij-move-up")) row.prev().before(row);
    else row.next().after(row);
    renumber($(this).closest(".zellij-repeater"));
  });
})(jQuery);
