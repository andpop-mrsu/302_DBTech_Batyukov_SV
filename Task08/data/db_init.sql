PRAGMA foreign_keys = ON;

--
-- Направления подготовки

CREATE TABLE direction (
    id    INTEGER PRIMARY KEY,
    code  TEXT    NOT NULL UNIQUE,          
    name  TEXT    NOT NULL UNIQUE
);

-- Дисциплины 
CREATE TABLE discipline (
    id   INTEGER PRIMARY KEY,
    name TEXT    NOT NULL UNIQUE
);

-- Учебный план: направление × дисциплина × семестр
CREATE TABLE curriculum (
    id            INTEGER PRIMARY KEY,
    direction_id  INTEGER NOT NULL REFERENCES direction(id) ON DELETE CASCADE,
    discipline_id INTEGER NOT NULL REFERENCES discipline(id) ON DELETE RESTRICT,
    semester      INTEGER NOT NULL CHECK (semester BETWEEN 1 AND 8),
    hours         INTEGER NOT NULL CHECK (hours > 0),
    control_type  TEXT    NOT NULL CHECK (control_type IN ('exam', 'credit')),
    UNIQUE (direction_id, discipline_id, semester)
);

--Учебные группы
CREATE TABLE study_group (
    id           INTEGER PRIMARY KEY,
    direction_id INTEGER NOT NULL REFERENCES direction(id) ON DELETE CASCADE,
    entry_year   INTEGER NOT NULL CHECK (entry_year BETWEEN 2000 AND 2100),
    number       INTEGER NOT NULL CHECK (number BETWEEN 101 AND 499),
    UNIQUE (direction_id, entry_year, number)
);

--Студенты
CREATE TABLE student (
    id          INTEGER PRIMARY KEY,
    last_name   TEXT    NOT NULL,
    first_name  TEXT    NOT NULL,
    middle_name TEXT,
    birth_date  TEXT    NOT NULL CHECK (birth_date GLOB '[0-3][0-9].[0-1][0-9].[0-9][0-9][0-9][0-9]'),
    gender      TEXT    NOT NULL CHECK (gender IN ('мужской', 'женский')),
    group_id    INTEGER NOT NULL REFERENCES study_group(id) ON DELETE RESTRICT
);


--Сдача (оценка/зачёт) по строке учебного плана

CREATE TABLE grade (
    id             INTEGER PRIMARY KEY,
    student_id     INTEGER NOT NULL REFERENCES student(id) ON DELETE CASCADE,
    curriculum_id  INTEGER NOT NULL REFERENCES curriculum(id) ON DELETE CASCADE,
    control_type   TEXT    NOT NULL CHECK (control_type IN ('exam', 'credit')),
    semester_score INTEGER CHECK (semester_score BETWEEN 0 AND 70),
    exam_score     INTEGER CHECK (exam_score BETWEEN 0 AND 30),
    final_grade    INTEGER CHECK (final_grade IN (2, 3, 4, 5)),
    pass           TEXT    CHECK (pass IN ('зачтено', 'не зачтено')),
    UNIQUE (student_id, curriculum_id),
  
    CHECK (
        (control_type = 'exam'
            AND semester_score IS NOT NULL
            AND exam_score     IS NOT NULL
            AND final_grade    IS NOT NULL
            AND pass           IS NULL)
        OR
        (control_type = 'credit'
            AND pass           IS NOT NULL
            AND semester_score IS NULL
            AND exam_score     IS NULL
            AND final_grade    IS NULL)
    ),

    CHECK (
        control_type <> 'exam'
        OR (
            (final_grade = 5 AND semester_score + exam_score >= 86 AND exam_score >= 16)
         OR (final_grade = 4 AND semester_score + exam_score >= 71 AND semester_score + exam_score < 86 AND exam_score >= 16)
         OR (final_grade = 3 AND semester_score >= 35 AND exam_score >= 16 AND semester_score + exam_score < 71)
         OR (final_grade = 2 AND (exam_score < 16 OR semester_score < 35))
        )
    )
);

INSERT INTO direction (id, code, name) VALUES
    (1, '02.03.02', 'Фундаментальная информатика и информационные технологии'),
    (2, '01.03.02', 'Прикладная математика и информатика'),
    (3, '09.03.04', 'Программная инженерия');


INSERT INTO discipline (id, name) VALUES
    (1,  'Математический анализ'),
    (2,  'Линейная алгебра и аналитическая геометрия'),
    (3,  'Дискретная математика'),
    (4,  'Теория вероятностей и математическая статистика'),
    (5,  'Программирование'),
    (6,  'Алгоритмы и структуры данных'),
    (7,  'Базы данных'),
    (8,  'Операционные системы'),
    (9,  'Физика'),
    (10, 'История'),
    (11, 'Философия'),
    (12, 'Иностранный язык'),
    (13, 'Математическая логика'),
    (14, 'Теория алгоритмов'),
    (15, 'Численные методы'),
    (16, 'Методы оптимизации'),
    (17, 'Уравнения математической физики'),
    (18, 'Компьютерные сети'),
    (19, 'Технологии разработки программного обеспечения'),
    (20, 'Веб-разработка'),
    (21, 'Распределённые системы'),
    (22, 'Тестирование программного обеспечения'),
    (23, 'Теория формальных языков и автоматов'),
    (24, 'Информационная безопасность');


INSERT INTO curriculum (id, direction_id, discipline_id, semester, hours, control_type) VALUES
 
    (1, 1, 1, 1, 72, 'exam'),  (2, 1, 1, 2, 72, 'exam'),
    (3, 1, 1, 3, 72, 'exam'),  (4, 1, 1, 4, 72, 'exam'),
    (5, 1, 2, 1, 54, 'exam'),
    (6, 1, 3, 2, 54, 'credit'),
    (7, 1, 4, 5, 72, 'exam'),
    (8, 1, 5, 1, 72, 'exam'),  (9, 1, 5, 2, 72, 'exam'),
    (10, 1, 6, 3, 72, 'exam'),
    (11, 1, 7, 4, 72, 'exam'),
    (12, 1, 8, 5, 72, 'credit'),
    (13, 1, 9, 2, 72, 'credit'),
    (14, 1, 10, 1, 36, 'credit'),
    (15, 1, 11, 5, 36, 'credit'),
    (16, 1, 12, 1, 36, 'credit'), (17, 1, 12, 2, 36, 'credit'),

    (18, 2, 1, 1, 72, 'exam'),  (19, 2, 1, 2, 72, 'exam'),
    (20, 2, 1, 3, 72, 'exam'),  (21, 2, 1, 4, 72, 'exam'),
    (22, 2, 2, 1, 54, 'exam'),
    (23, 2, 4, 3, 72, 'exam'),
    (24, 2, 5, 1, 72, 'exam'),  (25, 2, 5, 2, 72, 'exam'),
    (26, 2, 6, 3, 72, 'exam'),
    (27, 2, 7, 4, 72, 'exam'),
    (28, 2, 10, 1, 36, 'credit'),
    (29, 2, 11, 4, 36, 'credit'),
    (30, 2, 12, 1, 36, 'credit'), (31, 2, 12, 2, 36, 'credit'),

    (32, 3, 1, 1, 72, 'exam'),  (33, 3, 1, 2, 72, 'exam'),
    (34, 3, 2, 1, 54, 'exam'),
    (35, 3, 3, 2, 54, 'credit'),
    (36, 3, 4, 3, 72, 'exam'),
    (37, 3, 5, 1, 72, 'exam'),  (38, 3, 5, 2, 72, 'exam'),
    (39, 3, 6, 2, 72, 'exam'),
    (40, 3, 7, 3, 72, 'exam'),
    (41, 3, 8, 3, 72, 'credit'),
    (42, 3, 9, 2, 72, 'credit'),
    (43, 3, 10, 1, 36, 'credit'),
    (44, 3, 12, 1, 36, 'credit'), 
    (45, 3, 12, 2, 36, 'credit');

-- Дополнительные дисциплины учебных планов

INSERT INTO curriculum
    (id, direction_id, discipline_id, semester, hours, control_type)
VALUES
    -- Направление 1: Фундаментальная информатика и ИТ
    (46, 1, 13, 6, 72, 'exam'),
    (47, 1, 18, 6, 72, 'credit'),
    (48, 1, 15, 6, 72, 'exam'),
    (49, 1, 14, 7, 72, 'exam'),
    (50, 1, 23, 7, 72, 'exam'),
    (51, 1, 21, 8, 72, 'exam'),
    (52, 1, 24, 8, 36, 'credit'),
    -- Направление 2: Прикладная математика и информатика
    (53, 2, 15, 5, 72, 'exam'),
    (54, 2, 16, 5, 72, 'exam'),
    (55, 2, 13, 6, 72, 'exam'),
    (56, 2, 17, 6, 108, 'exam'),
    (57, 2, 14, 7, 72, 'exam'),
    (58, 2, 23, 7, 72, 'exam'),
    (59, 2, 17, 8, 108, 'exam'),
    (60, 2, 18, 8, 72, 'credit'),
    -- Направление 3: Программная инженерия
    (61, 3, 19, 4, 72, 'exam'),
    (62, 3, 20, 4, 72, 'exam'),
    (63, 3, 18, 5, 72, 'credit'),
    (64, 3, 22, 5, 72, 'exam'),
    (65, 3, 13, 6, 72, 'exam'),
    (66, 3, 21, 6, 72, 'exam'),
    (67, 3, 14, 7, 72, 'exam'),
    (68, 3, 24, 7, 36, 'credit'),
    (69, 3, 22, 8, 72, 'exam'),
    (70, 3, 21, 8, 72, 'exam');
   

INSERT INTO study_group (id, direction_id, entry_year, number) VALUES
    (1, 1, 2023, 401), (2, 1, 2024, 301), (3, 1, 2025, 201), (4, 1, 2026, 101),
    (5, 2, 2023, 403), (6, 2, 2024, 303), (7, 2, 2025, 203), (8, 2, 2026, 103),
    (9, 3, 2023, 404), (10, 3, 2024, 304), (11, 3, 2025, 204), (12, 3, 2026, 104);

INSERT INTO student (id, last_name, first_name, middle_name, birth_date, gender, group_id) VALUES
    (1,  'Иванов',   'Иван',    'Иванович',  '01.01.2000', 'мужской',  1),
    (2,  'Петрова',  'Анна',    'Сергеевна', '15.05.2001', 'женский',  1),
    (3,  'Сидоров',  'Пётр',    'Алексеевич','20.03.2002', 'мужской',  2),
    (4,  'Кузнецова', 'Елена',   'Викторовна','10.07.2003', 'женский',  2),
    (5,  'Смирнов',  'Алексей', 'Дмитриевич','05.11.2001', 'мужской',  3),
    (6,  'Орлова',   'Мария',   'Ивановна',  '22.02.2004', 'женский',  3),
    (7,  'Волков',   'Дмитрий', 'Николаевич','30.09.2003', 'мужской',  4),
    (8,  'Зайцева',  'Ольга',   'Петровна',  '12.12.2005', 'женский',  4),
    (9,  'Морозов',  'Николай', 'Олегович',  '18.04.2000', 'мужской',  5),
    (10, 'Лебедева', 'Татьяна', 'Андреевна', '25.06.2001', 'женский',  5),
    (11, 'Соколов',  'Андрей',  'Васильевич','08.08.2002', 'мужской',  6),
    (12, 'Виноградова','Наталья','Сергеевна','14.10.2003', 'женский',  6),
    (13, 'Козлов',   'Сергей',  'Игоревич',  '03.03.2001', 'мужской',  7),
    (14, 'Фёдорова', 'Ирина',   'Михайловна','19.05.2004', 'женский',  7),
    (15, 'Белов',    'Максим',  'Романович', '27.07.2003', 'мужской',  8),
    (16, 'Егорова',  'Светлана', 'Александровна','09.09.2005','женский',  8),
    (17, 'Новиков',  'Артём',   'Павлович',  '11.01.2000', 'мужской',  9),
    (18, 'Громова',  'Юлия',    'Денисовна', '21.02.2001', 'женский',  9),
    (19, 'Попов',    'Егор',    'Константинович','13.04.2002','мужской', 10),
    (20, 'Киселёва', 'Валерия', 'Олеговна',  '06.06.2003', 'женский', 10),
    (21, 'Тарасов',  'Роман',   'Юрьевич',   '17.09.2001', 'мужской', 11),
    (22, 'Миронова', 'Дарья',   'Алексеевна','28.11.2004', 'женский', 11),
    (23, 'Гусев',    'Кирилл',  'Максимович','04.05.2003', 'мужской', 12),
    (24, 'Комарова', 'Полина',  'Ивановна',  '16.08.2005', 'женский', 12);

INSERT INTO grade (student_id, curriculum_id, control_type, semester_score, exam_score, final_grade, pass) VALUES

    (1,  1,  'exam', 60, 26, 5, NULL),   
    (1,  8,  'exam', 55, 22, 4, NULL),   
    (2,  1,  'exam', 50, 20, 3, NULL),   
    (2,  8,  'exam', 40, 18, 3, NULL),   
    (3,  1,  'exam', 30, 10, 2, NULL),   
    (3,  8,  'exam', 65, 25, 5, NULL),   
    (9,  18, 'exam', 70, 28, 5, NULL),   
    (9,  24, 'exam', 60, 24, 4, NULL),   
    (17, 32, 'exam', 55, 20, 4, NULL),   
    (17, 37, 'exam', 45, 18, 3, NULL),   
    (1,  14, 'credit', NULL, NULL, NULL, 'зачтено'),
    (2,  14, 'credit', NULL, NULL, NULL, 'зачтено'),
    (17, 43, 'credit', NULL, NULL, NULL, 'зачтено');