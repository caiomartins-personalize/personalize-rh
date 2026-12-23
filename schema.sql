CREATE TABLE IF NOT EXISTS departments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  description TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS jobs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  description TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS work_schedules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(140) NOT NULL UNIQUE,
  schedule_type VARCHAR(24) NOT NULL DEFAULT 'semanal',
  shift_code VARCHAR(24) NULL,
  shift_start_time TIME NULL,
  shift_break_start TIME NULL,
  shift_break_end TIME NULL,
  shift_end_time TIME NULL,
  late_tolerance_minutes INT NOT NULL DEFAULT 5,
  extra_tolerance_minutes INT NOT NULL DEFAULT 10,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS work_schedule_days (
  id INT AUTO_INCREMENT PRIMARY KEY,
  schedule_id INT NOT NULL,
  weekday TINYINT NOT NULL,
  is_workday TINYINT(1) NOT NULL DEFAULT 0,
  start_time TIME NULL,
  break_start TIME NULL,
  break_end TIME NULL,
  has_break TINYINT(1) NOT NULL DEFAULT 1,
  end_time TIME NULL,
  expected_minutes INT NOT NULL DEFAULT 0,
  UNIQUE KEY schedule_weekday (schedule_id, weekday),
  FOREIGN KEY (schedule_id) REFERENCES work_schedules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS app_settings (
  setting_key VARCHAR(80) PRIMARY KEY,
  setting_value TEXT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS calendar_events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_date DATE NOT NULL,
  title VARCHAR(160) NOT NULL,
  type ENUM('feriado','ponto_facultativo','folga_coletiva') NOT NULL,
  notes TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY calendar_event_date_type (event_date, type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS absence_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(140) NOT NULL UNIQUE,
  active TINYINT(1) NOT NULL DEFAULT 1,
  description TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS employees (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_code VARCHAR(40) NULL UNIQUE,
  photo_path VARCHAR(220) NULL,
  full_name VARCHAR(180) NOT NULL,
  cpf VARCHAR(20) NOT NULL UNIQUE,
  rg VARCHAR(30) NULL,
  birth_date DATE NULL,
  phone VARCHAR(40) NULL,
  email VARCHAR(160) NULL,
  address TEXT NULL,
  schedule_id INT NULL,
  schedule_start_date DATE NULL,
  department_id INT NULL,
  job_id INT NULL,
  admission_date DATE NULL,
  contract_type VARCHAR(80) NULL,
  base_salary DECIMAL(12,2) DEFAULT 0,
  status ENUM('ativo','afastado','desligado') NOT NULL DEFAULT 'ativo',
  pis VARCHAR(40) NULL,
  ctps VARCHAR(60) NULL,
  bank_info TEXT NULL,
  emergency_contact VARCHAR(180) NULL,
  internal_notes TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (schedule_id) REFERENCES work_schedules(id) ON DELETE SET NULL,
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
  FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NULL,
  name VARCHAR(160) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('diretor','gerente','tecnico_administrativo','funcionario') NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS employee_schedule_assignments (
  employee_id INT NOT NULL,
  effective_from DATE NOT NULL,
  schedule_snapshot MEDIUMTEXT NOT NULL,
  cycle_start DATE NULL,
  reason VARCHAR(255) NOT NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (employee_id, effective_from),
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS employee_documents (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NOT NULL,
  uploaded_by INT NULL,
  title VARCHAR(160) NOT NULL,
  type VARCHAR(80) NOT NULL,
  file_name VARCHAR(220) NOT NULL,
  stored_name VARCHAR(220) NOT NULL,
  notes TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
  FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS occurrences (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NOT NULL,
  type ENUM('ferias','atestado','afastamento','falta','advertencia','treinamento') NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NULL,
  title VARCHAR(160) NOT NULL,
  description TEXT NULL,
  status ENUM('aberto','aprovado','recusado','concluido','cancelado') NOT NULL DEFAULT 'aberto',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS occurrence_attachments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  occurrence_id INT NOT NULL,
  uploaded_by INT NULL,
  file_name VARCHAR(220) NOT NULL,
  stored_name VARCHAR(220) NOT NULL,
  file_type VARCHAR(80) NULL,
  file_size INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (occurrence_id) REFERENCES occurrences(id) ON DELETE CASCADE,
  FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vacations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  status ENUM('programada','aprovada','em_andamento','concluida','cancelada') NOT NULL DEFAULT 'programada',
  notes TEXT NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS epi_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(160) NOT NULL,
  item_type ENUM('epi','epc','equipamento_individual') NOT NULL DEFAULT 'epi',
  ca VARCHAR(80) NULL,
  validity_months INT NULL,
  size_option VARCHAR(80) NULL,
  notes TEXT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS epi_deliveries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NOT NULL,
  sheet_type ENUM('epi','epc','equipamento_individual') NOT NULL DEFAULT 'epi',
  delivery_date DATE NOT NULL,
  delivery_type ENUM('inicial','troca','admissao','periodico_troca','mudanca_funcao','primeira_entrega','perda','reforco_seguranca','atualizacao_normas') NOT NULL DEFAULT 'admissao',
  exchange_reason ENUM('validade','solicitacao_funcionario','analise_responsavel') NULL,
  old_returned TINYINT(1) NULL,
  return_reason ENUM('desgaste_natural','perda','mal_uso','validade') NULL,
  generate_warning TINYINT(1) NOT NULL DEFAULT 0,
  generate_discount TINYINT(1) NOT NULL DEFAULT 0,
  responsible VARCHAR(160) NOT NULL,
  notes TEXT NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS epi_delivery_lines (
  id INT AUTO_INCREMENT PRIMARY KEY,
  delivery_id INT NOT NULL,
  epi_item_id INT NULL,
  item_name VARCHAR(160) NOT NULL,
  ca VARCHAR(80) NULL,
  validity_months INT NULL,
  size_option VARCHAR(80) NULL,
  quantity INT NOT NULL DEFAULT 1,
  expires_at DATE NULL,
  replacement_recorded TINYINT(1) NOT NULL DEFAULT 0,
  replaces_line_id INT NULL,
  replaced_quantity INT NULL,
  lost_quantity INT UNSIGNED NULL,
  CONSTRAINT epi_line_replacement_fk FOREIGN KEY (replaces_line_id) REFERENCES epi_delivery_lines(id) ON DELETE SET NULL,
  FOREIGN KEY (delivery_id) REFERENCES epi_deliveries(id) ON DELETE CASCADE,
  FOREIGN KEY (epi_item_id) REFERENCES epi_items(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS equipment_checklists (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NULL,
  employee_name VARCHAR(180) NOT NULL,
  job_name VARCHAR(160) NULL,
  inspection_date DATE NOT NULL,
  responsible_id INT NULL,
  responsible_name VARCHAR(160) NOT NULL,
  reason VARCHAR(255) NULL,
  notes TEXT NULL,
  items MEDIUMTEXT NOT NULL,
  status ENUM('pendente','concluido') NOT NULL DEFAULT 'pendente',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  completed_at DATETIME NULL,
  completed_by INT NULL,
  KEY checklist_employee_date (employee_id, inspection_date),
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL,
  FOREIGN KEY (responsible_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (completed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS warning_templates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  body TEXT NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS warnings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NOT NULL,
  template_id INT NULL,
  occurrence_id INT NULL,
  warning_date DATE NOT NULL,
  reason VARCHAR(180) NOT NULL,
  details TEXT NULL,
  witness_1 VARCHAR(160) NULL,
  witness_2 VARCHAR(160) NULL,
  responsible VARCHAR(160) NOT NULL,
  final_text TEXT NOT NULL,
  status ENUM('rascunho','emitida','cancelada') NOT NULL DEFAULT 'rascunho',
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
  FOREIGN KEY (template_id) REFERENCES warning_templates(id) ON DELETE SET NULL,
  FOREIGN KEY (occurrence_id) REFERENCES occurrences(id) ON DELETE SET NULL,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS point_imports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  imported_by INT NULL,
  original_file VARCHAR(220) NOT NULL,
  rows_total INT NOT NULL DEFAULT 0,
  rows_imported INT NOT NULL DEFAULT 0,
  notes TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (imported_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS point_entries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  import_id INT NULL,
  employee_id INT NULL,
  employee_ref VARCHAR(120) NULL,
  employee_name VARCHAR(180) NULL,
  entry_date DATE NOT NULL,
  entry_time TIME NULL,
  direction VARCHAR(40) NULL,
  source ENUM('importado','manual','corrigido') NOT NULL DEFAULT 'importado',
  raw_line TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (import_id) REFERENCES point_imports(id) ON DELETE SET NULL,
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS point_import_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  import_id INT NOT NULL,
  employee_code VARCHAR(120) NULL,
  employee_name VARCHAR(180) NULL,
  employee_id INT NULL,
  entry_date DATE NULL,
  entry_time TIME NULL,
  direction VARCHAR(40) NULL,
  status ENUM('importado','duplicado','descartado') NOT NULL,
  reason VARCHAR(220) NULL,
  raw_line TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (import_id) REFERENCES point_imports(id) ON DELETE CASCADE,
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS time_bank_adjustments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NOT NULL,
  adjustment_date DATE NOT NULL,
  minutes INT NOT NULL,
  reason VARCHAR(180) NOT NULL,
  notes TEXT NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS time_day_absences (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NOT NULL,
  absence_date DATE NOT NULL,
  absence_type_id INT NOT NULL,
  notes TEXT NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY employee_absence_day (employee_id, absence_date),
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
  FOREIGN KEY (absence_type_id) REFERENCES absence_types(id) ON DELETE RESTRICT,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS time_partial_day_confirmations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NOT NULL,
  work_date DATE NOT NULL,
  punches TEXT NOT NULL,
  reason TEXT NOT NULL,
  confirmed_by INT NULL,
  confirmed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY time_partial_day_lookup (employee_id, work_date, id),
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
  FOREIGN KEY (confirmed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS time_bank_closings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NOT NULL,
  competence CHAR(7) NOT NULL,
  previous_balance_minutes INT NOT NULL DEFAULT 0,
  period_balance_minutes INT NOT NULL DEFAULT 0,
  adjustment_minutes INT NOT NULL DEFAULT 0,
  final_balance_minutes INT NOT NULL DEFAULT 0,
  status ENUM('fechado','reaberto') NOT NULL DEFAULT 'fechado',
  closed_by INT NULL,
  closed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  reopened_by INT NULL,
  reopened_at TIMESTAMP NULL DEFAULT NULL,
  reopen_reason TEXT NULL,
  day_rules_version TINYINT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY employee_competence_timebank (employee_id, competence),
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
  FOREIGN KEY (closed_by) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (reopened_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS time_bank_closing_events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  closing_id INT NULL,
  employee_id INT NOT NULL,
  competence CHAR(7) NOT NULL,
  action ENUM('fechado','reaberto') NOT NULL,
  reason TEXT NULL,
  previous_balance_minutes INT NOT NULL DEFAULT 0,
  period_balance_minutes INT NOT NULL DEFAULT 0,
  adjustment_minutes INT NOT NULL DEFAULT 0,
  final_balance_minutes INT NOT NULL DEFAULT 0,
  performed_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY time_bank_closing_event_lookup (employee_id, competence, created_at),
  FOREIGN KEY (closing_id) REFERENCES time_bank_closings(id) ON DELETE SET NULL,
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
  FOREIGN KEY (performed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payroll_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(140) NOT NULL,
  kind ENUM('provento','desconto') NOT NULL,
  default_value DECIMAL(12,2) DEFAULT 0,
  description TEXT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY payroll_item_name_kind (name, kind)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payslips (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NOT NULL,
  competence CHAR(7) NOT NULL,
  payslip_type VARCHAR(16) NOT NULL DEFAULT 'normal',
  reference_year SMALLINT UNSIGNED NULL,
  installment TINYINT UNSIGNED NOT NULL DEFAULT 0,
  reference_period CHAR(7) GENERATED ALWAYS AS (COALESCE(CAST(reference_year AS CHAR), competence)) STORED,
  notes TEXT NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY payslip_reference (employee_id, payslip_type, reference_period, installment),
  FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payslip_lines (
  id INT AUTO_INCREMENT PRIMARY KEY,
  payslip_id INT NOT NULL,
  item_id INT NULL,
  description VARCHAR(160) NOT NULL,
  kind ENUM('provento','desconto') NOT NULL,
  reference VARCHAR(60) NULL,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  FOREIGN KEY (payslip_id) REFERENCES payslips(id) ON DELETE CASCADE,
  FOREIGN KEY (item_id) REFERENCES payroll_items(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO departments (name) VALUES ('Administrativo'), ('Produção'), ('Comercial');
INSERT IGNORE INTO jobs (name) VALUES ('Diretor'), ('Gerente'), ('Técnico Administrativo'), ('Funcionário');
INSERT IGNORE INTO absence_types (name) VALUES ('Atestado'), ('Declaração de horas'), ('Banco de horas autorizado'), ('Acordo com gestor'), ('Outro');
INSERT IGNORE INTO work_schedules (id, name, late_tolerance_minutes, extra_tolerance_minutes) VALUES
(1, 'Jornada padrão 44h', 5, 10);
INSERT IGNORE INTO work_schedule_days (schedule_id, weekday, is_workday, start_time, break_start, break_end, has_break, end_time, expected_minutes) VALUES
(1, 1, 1, '07:30:00', '11:30:00', '13:00:00', 1, '18:00:00', 540),
(1, 2, 1, '07:30:00', '11:30:00', '13:00:00', 1, '18:00:00', 540),
(1, 3, 1, '07:30:00', '11:30:00', '13:00:00', 1, '18:00:00', 540),
(1, 4, 1, '07:30:00', '11:30:00', '13:00:00', 1, '18:00:00', 540),
(1, 5, 1, '07:30:00', '11:30:00', '13:00:00', 1, '17:00:00', 480),
(1, 6, 0, NULL, NULL, NULL, 0, NULL, 0),
(1, 0, 0, NULL, NULL, NULL, 0, NULL, 0);
INSERT IGNORE INTO payroll_items (name, kind, default_value) VALUES
('Salário base', 'provento', 0),
('Horas extras', 'provento', 0),
('Adicional noturno', 'provento', 0),
('Vale transporte', 'desconto', 0),
('INSS', 'desconto', 0),
('Faltas e atrasos', 'desconto', 0),
('Adiantamento salarial', 'desconto', 0);
INSERT IGNORE INTO warning_templates (title, body) VALUES
('Uso de Celular', 'Advertimos {funcionario}, CPF {cpf}, ocupante do cargo {cargo}, pelo uso indevido de celular durante o expediente em {data_ocorrencia}. Descrição: {descricao}.'),
('Perda de EPI', 'Advertimos {funcionario}, CPF {cpf}, ocupante do cargo {cargo}, pela perda de EPI em {data_ocorrencia}. Motivo: {motivo}. Descrição: {descricao}.'),
('Atraso', 'Advertimos {funcionario}, CPF {cpf}, ocupante do cargo {cargo}, pelo atraso ocorrido em {data_ocorrencia}. Descrição: {descricao}.');
