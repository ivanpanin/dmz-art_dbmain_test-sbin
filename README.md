# dmz-art_dbmain_test-sbin

Sadržaj `/usr/local/sbin/` sa servera `nsvmdmz-db-test-main-01`.

## Skripte

| Fajl | Namena |
|------|--------|
| `checkDF` | Provera popunjenosti diskova |
| `kopiranje_baze_na_slave` | Replikacija baze na slave server |
| `makeBackup` | Backup servera |
| `import_csv_to_dabatase.php` | Import CSV podataka u bazu |
| `GDB.php` | Helper klasa za rad sa bazom |
| `db_conf.php` | Konfiguracija konekcije ka bazi |

## Cron raspored (root crontab)

```cron
# kopiranje baze na slave — radnim danima u 08:05
5 8 * * 1-5 /usr/local/sbin/kopiranje_baze_na_slave

# backup servera — svaki dan u 00:15
15 0 * * * /usr/local/sbin/makeBackup

# restart servera — nedeljom u 03:00
0 3 * * 7 /bin/systemctl stop mysql && /sbin/reboot
```

## Deployment

Fajlovi se postavljaju u `/usr/local/sbin/` sa root vlasništvom. Skripte (`checkDF`, `kopiranje_baze_na_slave`, `makeBackup`) treba da imaju execute permisije:

```bash
chmod 755 /usr/local/sbin/{checkDF,kopiranje_baze_na_slave,makeBackup}
chmod 644 /usr/local/sbin/{db_conf.php,GDB.php,import_csv_to_dabatase.php}
chown root:root /usr/local/sbin/*
```
