/**
 * SMS Pro - Main Application Logic
 * Author: Sikandar Hayat Baba
 */

const SMS = {
    init: function() {
        this.bindEvents();
        this.loadDashboardStats();
        this.loadInitialData();
    },

    bindEvents: function() {
        const self = this;

        // Navigation
        $(document).on('click', '.sms-nav-item', function(e) {
            e.preventDefault();
            const module = $(this).data('module');
            self.switchModule(module);
        });

        // Sidebar Toggle
        $('#smsMenuToggle').on('click', function() {
            $('#smsSidebar').toggleClass('open');
        });

        // Quick Actions
        $(document).on('click', '.sms-quick-btn', function() {
            const target = $(this).data('goto');
            self.switchModule(target);
        });

        // Modal Controls
        $(document).on('click', '[data-close]', function() {
            const modalId = $(this).data('close');
            $(`#${modalId}`).removeClass('open');
        });

        // Module Specific Refresh/Load
        $('#refreshDashboard').on('click', () => this.loadDashboardStats());
        $('#loadStudentsBtn').on('click', () => this.loadStudents());
        $('#loadClassesBtn').on('click', () => this.loadClasses());
        $('#loadTimetableBtn').on('click', () => this.loadTimetable());

        // Modal Openers
        $('#openAddStudentModal').on('click', () => $('#addStudentModal').addClass('open'));
        $('#openFeeModal').on('click', () => $('#feeModal').addClass('open'));
        $('#openExpenseModal').on('click', () => $('#expenseModal').addClass('open'));

        // Save Actions
        $('#saveStudentBtn').on('click', () => this.saveStudent());
        $('#generateChallanBtn').on('click', () => this.generateChallan());
        $('#saveExpenseBtn').on('click', () => this.saveExpense());
    },

    switchModule: function(module) {
        $('.sms-nav-item').removeClass('active');
        $(`.sms-nav-item[data-module="${module}"]`).addClass('active');
        $('.sms-module').removeClass('active');
        $(`#module-${module}`).addClass('active');
        
        // Auto-load data for specific modules
        if (module === 'students') this.loadStudents();
        if (module === 'classes') this.loadClasses();
        if (module === 'staff') this.loadStaff();
        if (module === 'fees') this.loadFees();
        if (module === 'library') this.loadLibrary();
        if (module === 'expenses') this.loadExpenses();
        if (module === 'timetable') this.loadTimetable();

        // Close sidebar on mobile after click
        if (window.innerWidth <= 768) {
            $('#smsSidebar').removeClass('open');
        }
    },

    ajax: function(action, data = {}) {
        data.action = action;
        data.nonce = SMS_PRO.nonce;
        return $.ajax({
            url: SMS_PRO.ajax_url,
            type: 'POST',
            data: data,
            dataType: 'json'
        });
    },

    loadDashboardStats: function() {
        this.ajax('sms_get_dashboard_stats').done(res => {
            if (res.success) {
                const s = res.data;
                $('#stat-students').text(s.students);
                $('#stat-staff').text(s.staff);
                $('#stat-fees-due').text(Number(s.fees_due).toLocaleString());
                $('#stat-attendance').text(s.attendance_today);
                $('#stat-classes').text(s.classes);
                $('#stat-fees-collected').text(Number(s.fees_collected).toLocaleString());
            }
        });
    },

    loadInitialData: function() {
        // Load class lists for dropdowns
        this.ajax('sms_get_classes').done(res => {
            if (res.success) {
                let options = '<option value="">Select Class</option>';
                res.data.forEach(c => {
                    options += `<option value="${c.id}">${c.name} ${c.section ? '('+c.section+')' : ''}</option>`;
                });
                $('#stuClass, #filterStudentClass, #attClassFilter, #ttClassFilter').html(options);
            }
        });
    },

    loadStudents: function() {
        const class_id = $('#filterStudentClass').val();
        this.ajax('sms_get_students', { class_id }).done(res => {
            let html = '';
            if (res.success && res.data.length) {
                res.data.forEach(s => {
                    html += `
                    <tr>
                        <td><strong>${s.roll_number}</strong></td>
                        <td>${s.first_name} ${s.last_name}</td>
                        <td>${s.class_name || 'N/A'}</td>
                        <td>${s.guardian_name || '—'}</td>
                        <td>${s.guardian_phone || '—'}</td>
                        <td><span class="sms-badge-status status-${s.status}">${s.status}</span></td>
                        <td>
                            <button class="sms-btn sms-btn-outline" style="padding:4px 8px;" onclick="SMS.editStudent(${s.id})">✎</button>
                        </td>
                    </tr>`;
                });
            } else {
                html = '<tr><td colspan="7" class="sms-empty">No students found.</td></tr>';
            }
            $('#studentsBody').html(html);
        });
    },

    saveStudent: function() {
        const data = {
            id: $('#studentId').val(),
            first_name: $('#stuFirstName').val(),
            last_name: $('#stuLastName').val(),
            dob: $('#stuDob').val(),
            gender: $('#stuGender').val(),
            class_id: $('#stuClass').val(),
            guardian_name: $('#stuGuardian').val(),
            guardian_phone: $('#stuPhone').val(),
            guardian_email: $('#stuEmail').val()
        };

        if (!data.first_name || !data.last_name) {
            alert('Name is required.');
            return;
        }

        this.ajax('sms_save_student', data).done(res => {
            if (res.success) {
                $('#addStudentModal').removeClass('open');
                this.loadStudents();
                this.loadDashboardStats();
                // Reset form
                $('#studentId, #stuFirstName, #stuLastName, #stuDob, #stuGuardian, #stuPhone, #stuEmail').val('');
            }
        });
    },

    loadFees: function() {
        this.ajax('sms_get_fees').done(res => {
            let html = '';
            if (res.success && res.data.length) {
                res.data.forEach(f => {
                    html += `
                    <tr>
                        <td>#${f.challan_no}</td>
                        <td>${f.student_name}<br><small>${f.roll_number}</small></td>
                        <td>${f.fee_type}</td>
                        <td>${f.amount}</td>
                        <td>${f.discount}</td>
                        <td>${f.due_date}</td>
                        <td><span class="sms-badge-status status-${f.status}">${f.status}</span></td>
                        <td>
                            ${f.status !== 'paid' ? `<button class="sms-btn sms-btn-primary" style="padding:4px 8px;" onclick="SMS.payFee(${f.id}, ${f.amount - f.discount})">Pay</button>` : '—'}
                        </td>
                    </tr>`;
                });
            } else {
                html = '<tr><td colspan="8" class="sms-empty">No fee records found.</td></tr>';
            }
            $('#feesBody').html(html);
        });
    },

    generateChallan: function() {
        const data = {
            student_id: $('#feeStudentId').val(),
            fee_type: $('#feeType').val(),
            amount: $('#feeAmount').val(),
            discount: $('#feeDiscount').val(),
            discount_reason: $('#feeDiscountReason').val(),
            due_date: $('#feeDueDate').val()
        };

        if (!data.student_id || !data.amount || !data.due_date) {
            alert('Required fields missing.');
            return;
        }

        this.ajax('sms_generate_fee_challan', data).done(res => {
            if (res.success) {
                $('#feeModal').removeClass('open');
                this.loadFees();
                this.loadDashboardStats();
            }
        });
    },

    loadTimetable: function() {
        const class_id = $('#ttClassFilter').val();
        if (!class_id) {
            $('#timetableGrid').find('.sms-tt-cell, .sms-tt-time, .sms-tt-block').remove();
            return;
        }

        this.ajax('sms_get_timetable', { class_id }).done(res => {
            if (res.success) {
                this.renderTimetable(res.data);
            }
        });
    },

    renderTimetable: function(data) {
        const grid = $('#timetableGrid');
        grid.find('.sms-tt-cell, .sms-tt-time, .sms-tt-block').remove();

        const times = ['08:00:00', '09:00:00', '10:00:00', '11:00:00', '12:00:00', '14:00:00', '15:00:00', '16:00:00'];
        const timeLabels = ['8:00 AM', '9:00 AM', '10:00 AM', '11:00 AM', '12:00 PM', '2:00 PM', '3:00 PM', '4:00 PM'];

        times.forEach((t, i) => {
            grid.append(`<div class="sms-tt-time">${timeLabels[i]}</div>`);
            for (let day = 1; day <= 5; day++) {
                const entry = data.find(item => item.day_of_week == day && item.start_time == t);
                let content = '';
                if (entry) {
                    const colorClass = this.getSubjectColor(entry.subject_name);
                    content = `
                        <div class="sms-tt-block ${colorClass}">
                            <div class="sms-tt-subject">${entry.subject_name}</div>
                            <div class="sms-tt-meta">T: ${entry.teacher_name}</div>
                            <div class="sms-tt-meta">R: ${entry.room || '—'}</div>
                        </div>`;
                }
                grid.append(`<div class="sms-tt-cell">${content}</div>`);
            }
        });
    },

    getSubjectColor: function(name) {
        name = name.toLowerCase();
        if (name.includes('math')) return 'tt-math';
        if (name.includes('science')) return 'tt-science';
        if (name.includes('history')) return 'tt-history';
        if (name.includes('physics')) return 'tt-physics';
        if (name.includes('english')) return 'tt-english';
        return 'tt-default';
    },

    loadClasses: function() {
        this.ajax('sms_get_classes').done(res => {
            let html = '';
            if (res.success && res.data.length) {
                res.data.forEach(c => {
                    html += `<tr><td>${c.name}</td><td>${c.section || '—'}</td><td>${c.capacity}</td><td><button class="sms-btn sms-btn-outline" style="padding:4px 8px;">✎</button></td></tr>`;
                });
            }
            $('#classesBody').html(html || '<tr><td colspan="4" class="sms-empty">No classes.</td></tr>');
        });
    },

    loadExpenses: function() {
        this.ajax('sms_get_expenses').done(res => {
            let html = '';
            if (res.success && res.data.length) {
                res.data.forEach(e => {
                    html += `<tr><td>${e.expense_date}</td><td>${e.category}</td><td>${e.description || '—'}</td><td>${e.amount}</td></tr>`;
                });
            }
            $('#expensesBody').html(html || '<tr><td colspan="4" class="sms-empty">No expenses.</td></tr>');
        });
    },

    saveExpense: function() {
        const data = {
            category: $('#expCategory').val(),
            amount: $('#expAmount').val(),
            expense_date: $('#expDate').val(),
            description: $('#expDesc').val()
        };
        this.ajax('sms_save_expense', data).done(res => {
            if (res.success) {
                $('#expenseModal').removeClass('open');
                this.loadExpenses();
                this.loadDashboardStats();
            }
        });
    },

    payFee: function(id, amount) {
        if (!confirm(`Confirm payment of PKR ${amount}?`)) return;
        this.ajax('sms_pay_fee', { id, amount, method: 'cash' }).done(res => {
            if (res.success) {
                this.loadFees();
                this.loadDashboardStats();
            }
        });
    }
};

jQuery(document).ready(function($) {
    window.$ = $;
    SMS.init();
    // Expose to window for inline onclicks
    window.SMS = SMS;
});
