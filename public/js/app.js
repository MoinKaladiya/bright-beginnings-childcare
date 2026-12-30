document.querySelectorAll("form[data-confirm]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

const printButton = document.getElementById("printReport");
if (printButton) {
    printButton.addEventListener("click", function () {
        window.print();
    });
}

const statusSelect = document.getElementById("status");
const lastDateField = document.getElementById("lastDateField");
if (statusSelect && lastDateField) {
    function updateLastDate() {
        const inactive = statusSelect.value !== "Active";
        lastDateField.hidden = !inactive;
        document.getElementById("lastAttendanceDate").required = inactive;
        document.getElementById("lastAttendanceDate").disabled = !inactive;
    }
    statusSelect.addEventListener("change", updateLastDate);
    updateLastDate();
}

const refreshButton = document.getElementById("refreshGroups");
if (refreshButton) {
    refreshButton.addEventListener("click", async function () {
        const message = document.getElementById("groupRefreshStatus");
        refreshButton.disabled = true;
        try {
            const response = await fetch(refreshButton.dataset.url);
            const html = await response.text();
            const page = new DOMParser().parseFromString(html, "text/html");
            const newSelect = page.getElementById("group_id");
            if (!response.ok || !newSelect)
                throw new Error("Could not refresh groups");
            const groupSelect = document.getElementById("group_id");
            const selectedValue = groupSelect.value;
            groupSelect.innerHTML = newSelect.innerHTML;
            groupSelect.value = selectedValue;
            document.querySelector(".formFooter button").disabled =
                groupSelect.options.length < 2;
            message.textContent = "Groups refreshed.";
        } catch (error) {
            message.textContent =
                "Could not refresh. Check your connection and sign-in.";
        }
        refreshButton.disabled = false;
    });
}
