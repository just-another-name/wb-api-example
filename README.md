### Тестовое API на фреймворке Laravel

### Основное

Запись данных в базу вызывается через командную строку:
```
php artisan wb:sync incomes --dateFrom=2024-01-01 --dateTo=2024-01-31
```
Параметры:
- тип: продажи sales, заказы orders, склады stocks, доходы incomes, все all.
- начальная дата dateFrom
- конечная дата dateFrom
- если выполнять запросы через очередь, то указать параметр --queue


### База данных
Хост: constantm.xsph.ru
Пользователь: constantm_wb_api
Пароль: WAK1%LxZXEQNBBND
Имя базы: constantm_wb_api
Таблицы: sales, orders, stockes, incomes.

Пример команды для подключения:
```
mysql -u constantm_wb_api -pWAK1%LxZXEQNBBND -h 192.168.1.100 constantm.xsph.ru constantm_wb_api
```
