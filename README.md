# Self-hosted private podcast service

A minimalist private podcast service for self-hosting, written in PHP (with some HTML, CSS and a pinch of JavaScript). It enables MP3 files to be uploaded to the server (`upload.php`), and generates a private podcast RSS feed (`feed.php`) that can be received by most podcast apps. Authentication credentials should be set up in the podcast app to allow for access to the feed. 

A nice feature of `privatepodcast` is that it uses the MP3 metadata (artist, title, etc.) to generate the podcast title and description. The service also provides for very basic episode management: delete episodes, edit metadata (title, artist, etc.).

This collection of scripts, documents and programs comes without any warranty. It includes a verbatim copy of [getID3](https://github.com/JamesHeinrich/getID3) (v1.9.23-202310190849).


## Deployment

Clone this repository, edit the files `site_config.php` and `index.php` to fit your needs and upload all the contents of `public_html` to your PHP-enabled web server.

There is a pre-configured `.htaccess` which may work with many web hosting plans, but might require additional tweaking.


## Recommended podcast apps

- [AntennaPod](https://antennapod.org/) (Android)
- [Overcast](https://overcast.fm/) (iOS)
