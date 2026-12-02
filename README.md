# Rheve Stock Tracker

A web application for the Rheve knitwear and clothing brand that will allow users to view their product inventory, record sales via barcodes scans, and provide a dashboard showing monthly profit/loss. This was built as part of SWE6011 Agile Programming (Assignment 2)

## Functionality
- Admin & staff login capabilities. Staff members do not have access to costs and therefore profit.
- Product catalogue and sku's. The entire catalogue can be imported from csv file. 
- Recording stock in and stock out along with an audit trail for all movements.
- Sales are recorded through the use of a usb scanner (Deli E14953) to read barcodes. 
- Cost price vs. Sale Price. Monthly Expenses. Profit/Loss. Launch Fund (to set aside funds). 
- Dashboard provides details on units in stock and what is considered "low" in terms of stock levels.

## Tech stack
Laravel 13 (PHP 8.3) REST API with Sanctum, React with Vite and Axios, and MySQL 8.

## Run it locally
Requires PHP 8.3, Composer, Node.js and MySQL.

1. Create a MySQL database called `rheve_stock_tracker`.
2. Install and set up the API:
   ```
   composer install
   cp .env.example .env
   php artisan key:generate
   php artisan migrate
   php artisan serve
   ```
   Put your own database username and password in `.env`. The API runs at http://127.0.0.1:8000.
3. In a second terminal, start the front end:
   ```
   cd frontend
   npm install
   npm run dev
   ```
4. Register the first account. The first user becomes the admin.

## Tests
```
php artisan test
```
There are 144 automated tests (24 unit and 120 feature). They run on every push with GitHub Actions, and the results are sent to Zephyr in Jira.

## Project documents
Jira project: SCRUM. Author: Maham Iqbal, student 2534074.
