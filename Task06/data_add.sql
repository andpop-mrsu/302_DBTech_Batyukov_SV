
PRAGMA foreign_keys = ON;
BEGIN IMMEDIATE;

INSERT INTO users (first_name, middle_name, last_name, email, gender, occupation)
VALUES
 ('Станислав', 'Владимирович', 'Батюков', 'bat1234@mail.ru', 'мужской', 'student'),
 ('Амир', NULL, 'Али', 'amir.ali@example.invalid', 'мужской', 'student'),
 ('Эвинир', 'Альфредович', 'Ариков', 'evinir.arikov@example.invalid', 'мужской', 'student'),
 ('Олеся', 'Дмитриевна', 'Бутяйкина', 'alesya.butyaykina@example.invalid', 'женский', 'student'),
 ('Дмитрий', 'Алексеевич', 'Верочкин', 'dmitry.verochkin@example.invalid', 'мужской', 'student');

INSERT INTO genres(name) VALUES ('Научная фантастика'), ('Драма'), ('Комедия');

INSERT INTO movies(title, year) VALUES
 ('Грань будущего', 2014),
 ('Утомленные солнцем', 1994),
 ('Миллионы Брюстера', 1985);

INSERT INTO movie_genres(movie_id, genre_id)
SELECT m.id, g.id FROM movies AS m JOIN genres AS g ON
 (m.title = 'Грань будущего' AND m.year = 2014 AND g.name = 'Научная фантастика') OR
 (m.title = 'Утомленные солнцем' AND m.year = 1994 AND g.name = 'Драма') OR
 (m.title = 'Миллионы Брюстера' AND m.year = 1985 AND g.name = 'Комедия');

INSERT INTO ratings(user_id, movie_id, rating, timestamp)
SELECT u.id, m.id, v.rating, unixepoch()
FROM users AS u
JOIN (SELECT 'Грань будущего' AS title, 2014 AS year, 5.0 AS rating
      UNION ALL SELECT 'Утомленные солнцем', 1994, 5.0
      UNION ALL SELECT 'Миллионы Брюстера', 1985, 4.5) AS v
JOIN movies AS m ON m.title = v.title AND m.year = v.year
WHERE u.email = 'bat1234@mail.ru';

COMMIT;
