# Weeb: ify

## What are we
*Weebi: ify* is a web app developped to be any otaku's aid for finding the accessories or items needed for their empty spots in their collections.
We aim to be the anime *honey* that doesn't intend to use your persoanl info. 
We'll use a collection of anime that can be saved as favorite in which we'll use real time notifications of collectables of such to add that missing piece to your missing spot on that shelf you want to build as well as notice if current favs are airing or not. 
This is are way of giving back to the community that we grew up in and have had maany good moments with, just another way to connect with such favorites in your life.

## Teamates
- s4mmywils0n : Sever & Stack Setup/ configuring database / API set up/ User Entity

- Cy-EF0510 : Template configuration / Securing Endpoints / Implementing Product Service / Spring Boot project skeleton

## Tech Stack
we are using PHP for our web app development, as well as Docker for our vm and MYSQL for our database

## API Documentation

## Running with Docker

Build and start the application:

```sh
docker build -t weeb-ify .
docker run --rm -p 8080:80 -v /absolute/path/to/.env:/var/www/html/.env:ro weeb-ify
```

Open `http://localhost:8080`. The mounted `.env` file should contain the PostgreSQL
connection settings `host`, `port`, `database`, `user`, and `password`. The `.env`
file is intentionally excluded from the Docker build context.

