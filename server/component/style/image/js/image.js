/**
 * Core image style viewer.
 * Opens only images marked with data-sh-image-open, and only same-origin URLs
 * already present on those links. Captions are written as text.
 */
(function () {
    var overlay = null;
    var items = [];
    var index = 0;
    var lastFocus = null;
    var zoomed = false;

    function sameOrigin(url) {
        try {
            return new URL(url, window.location.href).origin === window.location.origin;
        } catch (e) {
            return false;
        }
    }

    function groupOf(link) {
        return link.getAttribute("data-viewer-group") || "";
    }

    function collect(group) {
        var links = document.querySelectorAll("[data-sh-image-open]");
        var list = [];
        for (var i = 0; i < links.length; i++) {
            if (groupOf(links[i]) === group && sameOrigin(links[i].href)) {
                list.push(links[i]);
            }
        }
        return list;
    }

    function label(link, name, fallback) {
        var value = link.getAttribute(name);
        return value ? value : fallback;
    }

    function ensureOverlay() {
        if (overlay) {
            return overlay;
        }
        overlay = document.createElement("div");
        overlay.className = "sh-image-viewer";
        overlay.hidden = true;
        overlay.setAttribute("role", "dialog");
        overlay.setAttribute("aria-modal", "true");
        overlay.innerHTML =
            '<button type="button" class="sh-image-viewer__close"></button>' +
            '<div class="sh-image-viewer__stage">' +
            '<img class="sh-image-viewer__image" alt="">' +
            '<p class="sh-image-viewer__caption"></p>' +
            '<div class="sh-image-viewer__bar">' +
            '<button type="button" class="sh-image-viewer__prev"></button>' +
            '<a class="sh-image-viewer__download"></a>' +
            '<button type="button" class="sh-image-viewer__next"></button>' +
            "</div></div>";
        overlay.addEventListener("click", function (event) {
            if (event.target === overlay) {
                closeViewer();
            }
        });
        overlay.querySelector(".sh-image-viewer__close").addEventListener("click", closeViewer);
        overlay.querySelector(".sh-image-viewer__prev").addEventListener("click", function () {
            show(index - 1);
        });
        overlay.querySelector(".sh-image-viewer__next").addEventListener("click", function () {
            show(index + 1);
        });
        overlay.querySelector(".sh-image-viewer__image").addEventListener("click", function (event) {
            event.stopPropagation();
            setZoom(!zoomed);
        });
        document.body.appendChild(overlay);
        return overlay;
    }

    function setZoom(on) {
        if (!overlay) {
            return;
        }
        var image = overlay.querySelector(".sh-image-viewer__image");
        zoomed = !!on && image.naturalWidth > 0;
        if (zoomed) {
            overlay.classList.add("is-zoomed");
            image.style.width = image.naturalWidth + "px";
            image.style.height = image.naturalHeight + "px";
            image.style.cursor = "zoom-out";
        } else {
            overlay.classList.remove("is-zoomed");
            image.style.width = "";
            image.style.height = "";
            image.style.cursor = "";
            overlay.scrollTop = 0;
            overlay.scrollLeft = 0;
        }
    }

    function show(nextIndex) {
        if (!items.length) {
            return;
        }
        if (nextIndex < 0) {
            nextIndex = items.length - 1;
        }
        if (nextIndex >= items.length) {
            nextIndex = 0;
        }
        index = nextIndex;
        var link = items[index];
        var box = ensureOverlay();
        var image = box.querySelector(".sh-image-viewer__image");
        var caption = box.querySelector(".sh-image-viewer__caption");
        var download = box.querySelector(".sh-image-viewer__download");
        var closeBtn = box.querySelector(".sh-image-viewer__close");
        var prevBtn = box.querySelector(".sh-image-viewer__prev");
        var nextBtn = box.querySelector(".sh-image-viewer__next");
        var text = link.getAttribute("data-caption") || "";
        setZoom(false);
        image.src = link.href;
        image.alt = text;
        caption.textContent = text;
        closeBtn.textContent = label(link, "data-label-close", "Close");
        closeBtn.setAttribute("aria-label", closeBtn.textContent);
        prevBtn.textContent = label(link, "data-label-prev", "Previous image");
        nextBtn.textContent = label(link, "data-label-next", "Next image");
        download.textContent = label(link, "data-label-download", "Download image");
        download.href = link.href;
        download.setAttribute("download", link.getAttribute("data-download-name") || "image");
        download.hidden = link.getAttribute("data-allow-download") !== "1";
        image.onerror = function () {
            download.hidden = false;
        };
        var many = items.length > 1;
        prevBtn.hidden = !many;
        nextBtn.hidden = !many;
        box.hidden = false;
        closeBtn.focus();
    }

    function openViewer(link) {
        items = collect(groupOf(link));
        index = items.indexOf(link);
        if (index < 0) {
            return;
        }
        lastFocus = document.activeElement;
        show(index);
    }

    function closeViewer() {
        if (!overlay || overlay.hidden) {
            return;
        }
        overlay.hidden = true;
        setZoom(false);
        var image = overlay.querySelector(".sh-image-viewer__image");
        image.removeAttribute("src");
        if (lastFocus && typeof lastFocus.focus === "function") {
            lastFocus.focus();
        }
    }

    document.addEventListener("click", function (event) {
        var link = event.target.closest ? event.target.closest("[data-sh-image-open]") : null;
        if (!link || !sameOrigin(link.href)) {
            return;
        }
        event.preventDefault();
        openViewer(link);
    });

    document.addEventListener("keydown", function (event) {
        if (!overlay || overlay.hidden) {
            return;
        }
        if (event.key === "Escape") {
            event.preventDefault();
            closeViewer();
        } else if (event.key === "ArrowLeft") {
            event.preventDefault();
            show(index - 1);
        } else if (event.key === "ArrowRight") {
            event.preventDefault();
            show(index + 1);
        }
    });
})();
