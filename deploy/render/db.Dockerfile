# База тестового сайта. Дамп импортируется один раз — когда каталог данных на диске пуст.
FROM mariadb:11.4
COPY database.sql /docker-entrypoint-initdb.d/001-flazer.sql
RUN chmod 644 /docker-entrypoint-initdb.d/001-flazer.sql
# Подкаталог диска: в корне нового диска лежит lost+found
CMD ["mariadbd", "--datadir=/data/mysql"]
