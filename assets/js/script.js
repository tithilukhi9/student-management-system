document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-table-search]').forEach(function (input) {
        input.addEventListener('input', function () {
            var table = document.getElementById(input.dataset.tableSearch);
            if (!table) return;
            var query = input.value.trim().toLocaleLowerCase();
            table.querySelectorAll('tbody tr').forEach(function (row) {
                row.hidden = !row.textContent.toLocaleLowerCase().includes(query);
            });
        });
    });

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });

    document.querySelectorAll('[data-sidebar-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var sidebar = document.querySelector('[data-sidebar]');
            if (!sidebar) return;
            sidebar.classList.toggle('is-open');
            document.body.classList.toggle('sidebar-open');
        });
    });

    document.addEventListener('click', function (event) {
        var sidebar = document.querySelector('[data-sidebar]');
        if (!sidebar || !document.body.classList.contains('sidebar-open')) return;
        if (sidebar.contains(event.target) || event.target.closest('[data-sidebar-toggle]')) return;
        sidebar.classList.remove('is-open');
        document.body.classList.remove('sidebar-open');
    });

    var courseSelect = document.getElementById('course_id');
    var studentSelect = document.getElementById('student_id');
    if (courseSelect && studentSelect) {
        var filterStudents = function () {
            var courseId = courseSelect.value;
            var selectedIsVisible = false;
            Array.from(studentSelect.options).forEach(function (option) {
                if (!option.dataset.course) {
                    option.hidden = false;
                    return;
                }
                option.hidden = Boolean(courseId) && option.dataset.course !== courseId;
                if (option.selected && !option.hidden) selectedIsVisible = true;
            });
            if (!selectedIsVisible) studentSelect.value = '';
        };
        courseSelect.addEventListener('change', filterStudents);
        filterStudents();
    }
});
