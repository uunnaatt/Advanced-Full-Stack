<x-layouts.app title="Students">
    <h1>Students</h1>
    <a href="{{ route('students.create') }}" class="btn">Create Student</a>

    <div class="form-group" style="margin-top: 16px;">
        <label for="student-search">Search Students</label>
        <input
            type="search"
            id="student-search"
            placeholder="Search students..."
            autocomplete="off"
        >
        <p id="student-status" class="search-status" role="status"></p>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="student-table-body">
            {{-- Students will be loaded using Fetch API --}}
        </tbody>
    </table>

    <div id="student-pagination" class="pagination">
        <button type="button" id="student-previous" disabled>Previous</button>
        <span id="student-page">Page 1</span>
        <button type="button" id="student-next">Next</button>
    </div>

    <script>
        const STUDENT_DATA_URL = @json(route('students.data'));
        const DEBOUNCE_MS = 400;

        // Pagination state
        let currentStudentPage = 1;
        let lastStudentPage = 1;
        let studentController = null; // AbortController for the request in flight
        let studentSearchTimeout;      // debounce timer

        const studentSearch = document.querySelector('#student-search');
        const studentTableBody = document.querySelector('#student-table-body');
        const studentStatus = document.querySelector('#student-status');

        async function loadStudents(page = 1) {
            // Get the current search value.
            const search = studentSearch.value.trim();

            // Build the URL containing search and page.
            const params = new URLSearchParams({ page });
            if (search !== '') {
                params.set('search', search);
            }
            const url = `${STUDENT_DATA_URL}?${params}`;

            // Abort the previous request and create a new AbortController.
            if (studentController) {
                studentController.abort();
            }
            studentController = new AbortController();

            setStudentStatus('Loading...');

            try {
                // Send the Fetch request.
                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json' },
                    signal: studentController.signal,
                });

                // Check whether the response was successful.
                if (!response.ok) {
                    throw new Error(`Server responded with status ${response.status}`);
                }

                // Convert the response to JSON.
                const data = await response.json();

                // Render the students.
                studentTableBody.innerHTML = renderStudents(data);

                // Update the pagination state and controls.
                currentStudentPage = data.current_page;
                lastStudentPage = data.last_page;
                updateStudentPagination(currentStudentPage, lastStudentPage);

                setStudentStatus(`${data.total} student(s)` + (search ? ` matching "${search}"` : '') + '.');
            } catch (error) {
                // A cancelled request is expected, not an error.
                if (error.name === 'AbortError') {
                    return;
                }
                // Handle a genuine request error.
                console.error('Loading students failed:', error);
                studentTableBody.innerHTML =
                    '<tr><td colspan="5">Students could not be loaded.</td></tr>';
                setStudentStatus('Could not load students. Please check your connection and try again.', true);
            }
        }

        // Escape values before putting them into HTML (prevents XSS from student data).
        function escapeHtml(value) {
            return String(value ?? '')
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');
        }

        function renderStudents(data) {
            if (data.students.length === 0) {
                return `
                    <tr>
                        <td colspan="5">No students found.</td>
                    </tr>
                `;
            }

            let studentTableRows = '';

            data.students.forEach(student => {
                const id = encodeURIComponent(student.id);
                studentTableRows += `
                    <tr>
                        <td>${escapeHtml(student.id)}</td>
                        <td>${escapeHtml(student.name)}</td>
                        <td>${escapeHtml(student.email)}</td>
                        <td>${escapeHtml(student.phone)}</td>
                        <td>
                            <a href="/students/${id}">View</a>
                            <a href="/students/${id}/edit">Edit</a>
                        </td>
                    </tr>
                `;
            });

            return studentTableRows;
        }

        function updateStudentPagination(currentStudentPage, lastStudentPage) {
            const previousButton = document.querySelector('#student-previous');
            const nextButton = document.querySelector('#student-next');
            const pageLabel = document.querySelector('#student-page');

            // Disable Previous on the first page.
            previousButton.disabled = currentStudentPage === 1;

            // Disable Next on the last page.
            nextButton.disabled = currentStudentPage === lastStudentPage;

            // Display the current page.
            pageLabel.textContent = `Page ${currentStudentPage} of ${lastStudentPage}`;
        }

        function setStudentStatus(message, isError = false) {
            studentStatus.textContent = message;
            studentStatus.classList.toggle('error', isError);
        }

        // Load the first page when the page opens.
        document.addEventListener('DOMContentLoaded', function () {
            loadStudents(1);
        });

        document.querySelector('#student-next').addEventListener('click', function () {
            // Don't go past the last page.
            if (currentStudentPage >= lastStudentPage) {
                return;
            }
            loadStudents(currentStudentPage + 1);
        });

        document.querySelector('#student-previous').addEventListener('click', function () {
            // Don't go before page 1.
            if (currentStudentPage <= 1) {
                return;
            }
            loadStudents(currentStudentPage - 1);
        });

        // Debounced search: always restart from page 1.
        studentSearch.addEventListener('input', function () {
            // Cancel the previous timeout.
            clearTimeout(studentSearchTimeout);

            // Start a new timeout and load page 1 after it.
            studentSearchTimeout = setTimeout(() => loadStudents(1), DEBOUNCE_MS);
        });
    </script>
</x-layouts.app>
