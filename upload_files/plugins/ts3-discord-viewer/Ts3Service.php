<?php
declare(strict_types=1);

namespace MyNextCMS\Plugins\Ts3DiscordViewer;

use MyNextCMS\Core\Config;
use MyNextCMS\Core\Database;
use MyNextCMS\Core\Security;
use MyNextCMS\Services\Flags;
use PDO;

/**
 * Clean-Room Service für AddOn #12 „TeamSpeak 3 Viewer 2.0 & Discord“:
 * - Schema & Auto-Migration (SQLite & MySQL)
 * - Echter TCP-ServerQuery-Client (Live-Abfrage, DB-Cache, Webinterface-Konsole)
 * - Serverseitiger Discord-Widget-JSON-Fetcher (0 Tracking-Iframes)
 * - Hierarchischer Kanal-/Client-Baum mit Ausblendungs- & Kürzungsregeln
 * - 100 % eigenständige Clean-Room TS3-SVG-Icons & 85+ Serverinfo-Kennzahlen
 * - 110+ durchsuchbare TS3-ServerQuery-Befehls-Vorlagen
 */
final class Ts3Service
{
    public const string TABLE_SERVERS = 'plug_voice_servers';
    public const string CONFIG_KEY    = 'plugin_ts3_viewer_config';

    private static bool $schemaReady = false;

    /** @var array<string, int> Rollen-Hierarchie für Mindeststatus-Prüfung */
    private const array ROLE_WEIGHTS = [
        'guest'     => 0,
        'user'      => 10,
        'junior'    => 15,
        'member'    => 20,
        'vip'       => 30,
        'moderator' => 40,
        'supermod'  => 45,
        'admin'     => 50,
        'mainadmin' => 60,
    ];

    /** @var array<string, string> Rollen-Labels für ACP-Dropdowns */
    public const array ROLE_OPTIONS = [
        'guest'     => 'Gast (alle Besucher)',
        'user'      => 'Registrierter Benutzer',
        'member'    => 'Member',
        'vip'       => 'VIP',
        'moderator' => 'Moderator',
        'admin'     => 'Administrator',
        'mainadmin' => 'Hauptadministrator',
    ];

    /** @var array<string, array{label: string, icon: string, fmt: string}> Alle 85+ TS3 virtualserver_* Statistik-Felder */
    public const array SERVERINFO_FIELDS = [
        'virtualserver_name'                                     => ['label' => 'Servername', 'icon' => 'si_name', 'fmt' => 'text'],
        'virtualserver_welcomemessage'                           => ['label' => 'Willkommensnachricht', 'icon' => 'si_welcome', 'fmt' => 'text'],
        'virtualserver_platform'                                 => ['label' => 'Betriebssystem', 'icon' => 'si_os', 'fmt' => 'text'],
        'virtualserver_version'                                  => ['label' => 'TS3 Version', 'icon' => 'si_version', 'fmt' => 'text'],
        'virtualserver_maxclients'                               => ['label' => 'Maximal mögliche User', 'icon' => 'si_users', 'fmt' => 'int'],
        'virtualserver_clientsonline'                            => ['label' => 'User Online', 'icon' => 'si_users', 'fmt' => 'clients'],
        'virtualserver_channelsonline'                           => ['label' => 'Erstellte Kanäle', 'icon' => 'si_channels', 'fmt' => 'int'],
        'virtualserver_flag_password'                            => ['label' => 'Server-Passwort', 'icon' => 'si_password', 'fmt' => 'bool'],
        'virtualserver_created'                                  => ['label' => 'Serverinbetriebnahme', 'icon' => 'si_created', 'fmt' => 'date'],
        'virtualserver_uptime'                                   => ['label' => 'Laufzeit (Uptime)', 'icon' => 'si_uptime', 'fmt' => 'duration'],
        'virtualserver_ip'                                       => ['label' => 'Server IP', 'icon' => 'si_ip', 'fmt' => 'text'],
        'virtualserver_port'                                     => ['label' => 'Server Port', 'icon' => 'si_ip', 'fmt' => 'int'],
        'virtualserver_status'                                   => ['label' => 'Server Status', 'icon' => 'si_status', 'fmt' => 'text'],
        'virtualserver_hostmessage'                              => ['label' => 'Host Nachricht', 'icon' => 'si_welcome', 'fmt' => 'text'],
        'virtualserver_hostmessage_mode'                         => ['label' => 'Host Nachricht Modus', 'icon' => 'si_info', 'fmt' => 'int'],
        'virtualserver_name_phonetic'                            => ['label' => 'Phonetischer Servername', 'icon' => 'si_name', 'fmt' => 'text'],
        'virtualserver_needed_identity_security_level'           => ['label' => 'Sicherheitsstufe', 'icon' => 'si_security', 'fmt' => 'int'],
        'virtualserver_reserved_slots'                           => ['label' => 'Reservierte Slots', 'icon' => 'si_users', 'fmt' => 'int'],
        'virtualserver_queryclientsonline'                       => ['label' => 'Query-User Online', 'icon' => 'si_users', 'fmt' => 'int'],
        'virtualserver_client_connections'                       => ['label' => 'Client-Verbindungen', 'icon' => 'si_users', 'fmt' => 'int'],
        'virtualserver_query_client_connections'                 => ['label' => 'Query-Verbindungen', 'icon' => 'si_users', 'fmt' => 'int'],
        'virtualserver_total_ping'                               => ['label' => 'Ø Ping aller User (ms)', 'icon' => 'si_status', 'fmt' => 'ms'],
        'virtualserver_total_packetloss_speech'                  => ['label' => 'Ø Paketverlust Sprache', 'icon' => 'si_status', 'fmt' => 'pct'],
        'virtualserver_total_packetloss_keepalive'               => ['label' => 'Ø Paketverlust Keepalive', 'icon' => 'si_status', 'fmt' => 'pct'],
        'virtualserver_total_packetloss_control'                 => ['label' => 'Ø Paketverlust Steuerung', 'icon' => 'si_status', 'fmt' => 'pct'],
        'virtualserver_total_packetloss_total'                   => ['label' => 'Ø Paketverlust Gesamt', 'icon' => 'si_status', 'fmt' => 'pct'],
        'connection_bytes_received_total'                        => ['label' => 'Bytes gesamt empfangen', 'icon' => 'si_traffic', 'fmt' => 'bytes'],
        'connection_bytes_sent_total'                            => ['label' => 'Bytes gesamt gesendet', 'icon' => 'si_traffic', 'fmt' => 'bytes'],
        'connection_packets_received_total'                      => ['label' => 'Pakete gesamt empfangen', 'icon' => 'si_traffic', 'fmt' => 'int'],
        'connection_packets_sent_total'                          => ['label' => 'Pakete gesamt gesendet', 'icon' => 'si_traffic', 'fmt' => 'int'],
        'connection_bandwidth_received_last_second_total'        => ['label' => 'Bandbreite Eingehend (1s)', 'icon' => 'si_traffic', 'fmt' => 'bps'],
        'connection_bandwidth_sent_last_second_total'            => ['label' => 'Bandbreite Ausgehend (1s)', 'icon' => 'si_traffic', 'fmt' => 'bps'],
        'connection_bandwidth_received_last_minute_total'        => ['label' => 'Bandbreite Eingehend (1m)', 'icon' => 'si_traffic', 'fmt' => 'bps'],
        'connection_bandwidth_sent_last_minute_total'            => ['label' => 'Bandbreite Ausgehend (1m)', 'icon' => 'si_traffic', 'fmt' => 'bps'],
        'virtualserver_month_bytes_downloaded'                   => ['label' => 'Monatlicher Download', 'icon' => 'si_traffic', 'fmt' => 'bytes'],
        'virtualserver_month_bytes_uploaded'                     => ['label' => 'Monatlicher Upload', 'icon' => 'si_traffic', 'fmt' => 'bytes'],
        'virtualserver_total_bytes_downloaded'                   => ['label' => 'Gesamter Download', 'icon' => 'si_traffic', 'fmt' => 'bytes'],
        'virtualserver_total_bytes_uploaded'                     => ['label' => 'Gesamter Upload', 'icon' => 'si_traffic', 'fmt' => 'bytes'],
        'virtualserver_download_quota'                           => ['label' => 'Download-Quota (MB)', 'icon' => 'si_traffic', 'fmt' => 'int'],
        'virtualserver_upload_quota'                             => ['label' => 'Upload-Quota (MB)', 'icon' => 'si_traffic', 'fmt' => 'int'],
        'virtualserver_max_download_total_bandwidth'             => ['label' => 'Max. Download-Bandbreite', 'icon' => 'si_traffic', 'fmt' => 'bps'],
        'virtualserver_max_upload_total_bandwidth'               => ['label' => 'Max. Upload-Bandbreite', 'icon' => 'si_traffic', 'fmt' => 'bps'],
        'connection_filetransfer_bandwidth_sent'                 => ['label' => 'Filetransfer Ausgehend', 'icon' => 'si_traffic', 'fmt' => 'bps'],
        'connection_filetransfer_bandwidth_received'             => ['label' => 'Filetransfer Eingehend', 'icon' => 'si_traffic', 'fmt' => 'bps'],
        'connection_filetransfer_bytes_sent_total'               => ['label' => 'Filetransfer Bytes Gesendet', 'icon' => 'si_traffic', 'fmt' => 'bytes'],
        'connection_filetransfer_bytes_received_total'           => ['label' => 'Filetransfer Bytes Empfangen', 'icon' => 'si_traffic', 'fmt' => 'bytes'],
        'virtualserver_codec_encryption_mode'                    => ['label' => 'Codec-Verschlüsselung', 'icon' => 'si_security', 'fmt' => 'int'],
        'virtualserver_unique_identifier'                        => ['label' => 'Eindeutige Server-UID', 'icon' => 'si_info', 'fmt' => 'text'],
        'virtualserver_id'                                       => ['label' => 'Virtuelle Server-ID', 'icon' => 'si_info', 'fmt' => 'int'],
        'virtualserver_machine_id'                               => ['label' => 'Machine-ID', 'icon' => 'si_info', 'fmt' => 'text'],
        'virtualserver_autostart'                                => ['label' => 'Autostart', 'icon' => 'si_status', 'fmt' => 'bool'],
        'virtualserver_weblist_enabled'                          => ['label' => 'In globaler Weblist', 'icon' => 'si_info', 'fmt' => 'bool'],
        'virtualserver_ask_for_privilegekey'                     => ['label' => 'Privilege-Key abfragen', 'icon' => 'si_security', 'fmt' => 'bool'],
        'virtualserver_default_server_group'                     => ['label' => 'Standard-Servergruppe', 'icon' => 'si_info', 'fmt' => 'int'],
        'virtualserver_default_channel_group'                    => ['label' => 'Standard-Kanalgruppe', 'icon' => 'si_info', 'fmt' => 'int'],
        'virtualserver_default_channel_admin_group'              => ['label' => 'Standard-Kanaladmingruppe', 'icon' => 'si_info', 'fmt' => 'int'],
        'virtualserver_min_client_version'                       => ['label' => 'Min. Client-Version', 'icon' => 'si_version', 'fmt' => 'text'],
        'virtualserver_hostbanner_url'                           => ['label' => 'Host-Banner URL', 'icon' => 'si_info', 'fmt' => 'text'],
        'virtualserver_hostbanner_gfx_url'                       => ['label' => 'Host-Banner Bild-URL', 'icon' => 'si_info', 'fmt' => 'text'],
        'virtualserver_hostbanner_gfx_interval'                  => ['label' => 'Host-Banner Intervall', 'icon' => 'si_info', 'fmt' => 'int'],
        'virtualserver_hostbanner_mode'                          => ['label' => 'Host-Banner Modus', 'icon' => 'si_info', 'fmt' => 'int'],
        'virtualserver_hostbutton_tooltip'                       => ['label' => 'Host-Button Tooltip', 'icon' => 'si_info', 'fmt' => 'text'],
        'virtualserver_hostbutton_url'                           => ['label' => 'Host-Button URL', 'icon' => 'si_info', 'fmt' => 'text'],
        'virtualserver_hostbutton_gfx_url'                       => ['label' => 'Host-Button Icon-URL', 'icon' => 'si_info', 'fmt' => 'text'],
        'virtualserver_complain_autoban_count'                   => ['label' => 'Beschwerde-Autoban Anzahl', 'icon' => 'si_security', 'fmt' => 'int'],
        'virtualserver_complain_autoban_time'                    => ['label' => 'Beschwerde-Autoban Dauer (s)', 'icon' => 'si_security', 'fmt' => 'int'],
        'virtualserver_complain_remove_time'                     => ['label' => 'Beschwerde-Ablaufzeit (s)', 'icon' => 'si_security', 'fmt' => 'int'],
        'virtualserver_min_clients_in_channel_before_forced_silence' => ['label' => 'Min. Clients für Stille', 'icon' => 'si_info', 'fmt' => 'int'],
        'virtualserver_priority_speaker_dimm_modificator'        => ['label' => 'Priority-Speaker Abschwächung', 'icon' => 'si_info', 'fmt' => 'text'],
        'virtualserver_antiflood_points_tick_reduce'             => ['label' => 'Anti-Flood Reduktion/Tick', 'icon' => 'si_security', 'fmt' => 'int'],
        'virtualserver_antiflood_points_needed_command_block'    => ['label' => 'Anti-Flood Befehls-Block', 'icon' => 'si_security', 'fmt' => 'int'],
        'virtualserver_antiflood_points_needed_ip_block'         => ['label' => 'Anti-Flood IP-Block', 'icon' => 'si_security', 'fmt' => 'int'],
        'virtualserver_log_client'                               => ['label' => 'Client-Logging', 'icon' => 'si_info', 'fmt' => 'bool'],
        'virtualserver_log_query'                                => ['label' => 'Query-Logging', 'icon' => 'si_info', 'fmt' => 'bool'],
        'virtualserver_log_channel'                              => ['label' => 'Channel-Logging', 'icon' => 'si_info', 'fmt' => 'bool'],
        'virtualserver_log_permissions'                          => ['label' => 'Rechte-Logging', 'icon' => 'si_info', 'fmt' => 'bool'],
        'virtualserver_log_server'                               => ['label' => 'Server-Logging', 'icon' => 'si_info', 'fmt' => 'bool'],
        'virtualserver_log_filetransfer'                         => ['label' => 'Filetransfer-Logging', 'icon' => 'si_info', 'fmt' => 'bool'],
        'virtualserver_channel_temp_delete_delay_default'        => ['label' => 'Temp-Channel Lösch-Delay (s)', 'icon' => 'si_channels', 'fmt' => 'int'],
        'virtualserver_filebase'                                 => ['label' => 'Datei-Basisverzeichnis', 'icon' => 'si_info', 'fmt' => 'text'],
        'virtualserver_icon_id'                                  => ['label' => 'Server-Icon CRC32', 'icon' => 'si_info', 'fmt' => 'text'],
        'virtualserver_packets_sent_speech'                      => ['label' => 'Sprachpakete gesendet', 'icon' => 'si_traffic', 'fmt' => 'int'],
        'virtualserver_bytes_sent_speech'                        => ['label' => 'Sprachdaten gesendet', 'icon' => 'si_traffic', 'fmt' => 'bytes'],
        'virtualserver_packets_received_speech'                  => ['label' => 'Sprachpakete empfangen', 'icon' => 'si_traffic', 'fmt' => 'int'],
        'virtualserver_bytes_received_speech'                    => ['label' => 'Sprachdaten empfangen', 'icon' => 'si_traffic', 'fmt' => 'bytes'],
        'virtualserver_packets_sent_keepalive'                   => ['label' => 'Keepalive-Pakete gesendet', 'icon' => 'si_traffic', 'fmt' => 'int'],
        'virtualserver_bytes_sent_keepalive'                     => ['label' => 'Keepalive-Daten gesendet', 'icon' => 'si_traffic', 'fmt' => 'bytes'],
        'virtualserver_packets_received_keepalive'               => ['label' => 'Keepalive-Pakete empfangen', 'icon' => 'si_traffic', 'fmt' => 'int'],
        'virtualserver_bytes_received_keepalive'                 => ['label' => 'Keepalive-Daten empfangen', 'icon' => 'si_traffic', 'fmt' => 'bytes'],
        'virtualserver_packets_sent_control'                     => ['label' => 'Steuerpakete gesendet', 'icon' => 'si_traffic', 'fmt' => 'int'],
        'virtualserver_bytes_sent_control'                       => ['label' => 'Steuerdaten gesendet', 'icon' => 'si_traffic', 'fmt' => 'bytes'],
        'virtualserver_packets_received_control'                 => ['label' => 'Steuerpakete empfangen', 'icon' => 'si_traffic', 'fmt' => 'int'],
        'virtualserver_bytes_received_control'                   => ['label' => 'Steuerdaten empfangen', 'icon' => 'si_traffic', 'fmt' => 'bytes'],
    ];

    /** @var array<string, array{cat: string, cmd: string}> Alle 110+ TS3-ServerQuery-Befehls-Vorlagen für das Webinterface */
    public const array WEB_COMMANDS = [
        'help'                                => ['cat' => 'Hilfe', 'cmd' => 'help channellist'],
        'whoami'                              => ['cat' => 'Server', 'cmd' => 'whoami'],
        'version'                             => ['cat' => 'Server', 'cmd' => 'version'],
        'serverinfo'                          => ['cat' => 'Server', 'cmd' => 'serverinfo'],
        'hostinfo'                            => ['cat' => 'Instanz', 'cmd' => 'hostinfo'],
        'instanceinfo'                        => ['cat' => 'Instanz', 'cmd' => 'instanceinfo'],
        'instanceedit'                        => ['cat' => 'Instanz', 'cmd' => 'instanceedit serverinstance_filetransfer_port=30033'],
        'bindinglist'                         => ['cat' => 'Instanz', 'cmd' => 'bindinglist'],
        'serverlist'                          => ['cat' => 'Server', 'cmd' => 'serverlist'],
        'serveridgetbyport'                   => ['cat' => 'Server', 'cmd' => 'serveridgetbyport virtualserver_port=9987'],
        'servercreate'                        => ['cat' => 'Server', 'cmd' => 'servercreate virtualserver_name=Neuer\sServer'],
        'serverdelete'                        => ['cat' => 'Server', 'cmd' => 'serverdelete sid=2'],
        'serverstart'                         => ['cat' => 'Server', 'cmd' => 'serverstart sid=1'],
        'serverstop'                          => ['cat' => 'Server', 'cmd' => 'serverstop sid=1'],
        'serverrequestconnectioninfo'         => ['cat' => 'Server', 'cmd' => 'serverrequestconnectioninfo'],
        'serveredit'                          => ['cat' => 'Server', 'cmd' => 'serveredit virtualserver_name=MyNextGaming\sTS3'],
        'serversnapshotcreate'                => ['cat' => 'Server', 'cmd' => 'serversnapshotcreate'],
        'serversnapshotdeploy'                => ['cat' => 'Server', 'cmd' => 'serversnapshotdeploy'],
        'servernotifyregister'                => ['cat' => 'Server', 'cmd' => 'servernotifyregister event=server'],
        'servernotifyunregister'              => ['cat' => 'Server', 'cmd' => 'servernotifyunregister'],
        'gm (Globale Nachricht)'              => ['cat' => 'Nachrichten', 'cmd' => 'gm msg=Hallo\sCommunity!'],
        'sendtextmessage'                     => ['cat' => 'Nachrichten', 'cmd' => 'sendtextmessage targetmode=3 target=1 msg=Hallo\sServer!'],
        'logview'                             => ['cat' => 'Logs', 'cmd' => 'logview lines=30'],
        'logadd'                              => ['cat' => 'Logs', 'cmd' => 'logadd loglevel=4 logmsg=Admin-Hinweis'],
        'channellist'                         => ['cat' => 'Kanäle', 'cmd' => 'channellist -topic -flags -voice -limits -icon'],
        'channelinfo'                         => ['cat' => 'Kanäle', 'cmd' => 'channelinfo cid=1'],
        'channelfind'                         => ['cat' => 'Kanäle', 'cmd' => 'channelfind pattern=Lobby'],
        'channelcreate'                       => ['cat' => 'Kanäle', 'cmd' => 'channelcreate channel_name=Neuer\sKanal channel_topic=Thema channel_flag_permanent=1 channel_codec=4 channel_codec_quality=6'],
        'channeledit'                         => ['cat' => 'Kanäle', 'cmd' => 'channeledit cid=1 channel_topic=Neues\sTopic'],
        'channelmove'                         => ['cat' => 'Kanäle', 'cmd' => 'channelmove cid=2 cpid=0 order=0'],
        'channeldelete'                       => ['cat' => 'Kanäle', 'cmd' => 'channeldelete cid=99 force=1'],
        'channelpermlist'                     => ['cat' => 'Kanäle', 'cmd' => 'channelpermlist cid=1'],
        'channeladdperm'                      => ['cat' => 'Kanäle', 'cmd' => 'channeladdperm cid=1 permsid=i_channel_needed_join_power permvalue=50'],
        'channeldelperm'                      => ['cat' => 'Kanäle', 'cmd' => 'channeldelperm cid=1 permsid=i_channel_needed_join_power'],
        'channelgrouplist'                    => ['cat' => 'Gruppen', 'cmd' => 'channelgrouplist'],
        'channelgroupadd'                     => ['cat' => 'Gruppen', 'cmd' => 'channelgroupadd name=Channel\sAdmin'],
        'channelgroupdel'                     => ['cat' => 'Gruppen', 'cmd' => 'channelgroupdel cgid=13 force=1'],
        'channelgrouprename'                  => ['cat' => 'Gruppen', 'cmd' => 'channelgrouprename cgid=13 name=Neuer\sName'],
        'channelgrouppermlist'                => ['cat' => 'Gruppen', 'cmd' => 'channelgrouppermlist cgid=5'],
        'channelgroupaddperm'                 => ['cat' => 'Gruppen', 'cmd' => 'channelgroupaddperm cgid=5 permsid=i_channel_join_power permvalue=50'],
        'channelgroupdelperm'                 => ['cat' => 'Gruppen', 'cmd' => 'channelgroupdelperm cgid=5 permsid=i_channel_join_power'],
        'channelgroupclientlist'              => ['cat' => 'Gruppen', 'cmd' => 'channelgroupclientlist cid=1 cgid=5'],
        'setclientchannelgroup'               => ['cat' => 'Gruppen', 'cmd' => 'setclientchannelgroup cgid=5 cid=1 cldbid=2'],
        'servergrouplist'                     => ['cat' => 'Gruppen', 'cmd' => 'servergrouplist'],
        'servergroupadd'                      => ['cat' => 'Gruppen', 'cmd' => 'servergroupadd name=Clan\sMember'],
        'servergroupdel'                      => ['cat' => 'Gruppen', 'cmd' => 'servergroupdel sgid=13 force=1'],
        'servergrouprename'                   => ['cat' => 'Gruppen', 'cmd' => 'servergrouprename sgid=13 name=Neuer\sName'],
        'servergrouppermlist'                 => ['cat' => 'Gruppen', 'cmd' => 'servergrouppermlist sgid=6'],
        'servergroupaddperm'                  => ['cat' => 'Gruppen', 'cmd' => 'servergroupaddperm sgid=6 permsid=i_channel_join_power permvalue=75 permnegated=0 permskip=0'],
        'servergroupdelperm'                  => ['cat' => 'Gruppen', 'cmd' => 'servergroupdelperm sgid=6 permsid=i_channel_join_power'],
        'servergroupaddclient'                => ['cat' => 'Gruppen', 'cmd' => 'servergroupaddclient sgid=6 cldbid=3'],
        'servergroupdelclient'                => ['cat' => 'Gruppen', 'cmd' => 'servergroupdelclient sgid=6 cldbid=3'],
        'servergroupclientlist'               => ['cat' => 'Gruppen', 'cmd' => 'servergroupclientlist sgid=6 -names'],
        'servergroupsbyclientid'              => ['cat' => 'Gruppen', 'cmd' => 'servergroupsbyclientid cldbid=3'],
        'clientlist'                          => ['cat' => 'Clients', 'cmd' => 'clientlist -uid -away -voice -info -times -groups -country -icon'],
        'clientinfo'                          => ['cat' => 'Clients', 'cmd' => 'clientinfo clid=1'],
        'clientfind'                          => ['cat' => 'Clients', 'cmd' => 'clientfind pattern=Admin'],
        'clientedit'                          => ['cat' => 'Clients', 'cmd' => 'clientedit clid=1 client_description=Clan-Mitglied'],
        'clientdblist'                        => ['cat' => 'Clients', 'cmd' => 'clientdblist start=0 duration=25'],
        'clientdbfind'                        => ['cat' => 'Clients', 'cmd' => 'clientdbfind pattern=Admin'],
        'clientdbedit'                        => ['cat' => 'Clients', 'cmd' => 'clientdbedit cldbid=2 client_description=Notiz'],
        'clientdbdelete'                      => ['cat' => 'Clients', 'cmd' => 'clientdbdelete cldbid=99'],
        'clientgetids'                        => ['cat' => 'Clients', 'cmd' => 'clientgetids cluid=UID_HIER'],
        'clientgetdbidfromuid'                => ['cat' => 'Clients', 'cmd' => 'clientgetdbidfromuid cluid=UID_HIER'],
        'clientgetnamefromuid'                => ['cat' => 'Clients', 'cmd' => 'clientgetnamefromuid cluid=UID_HIER'],
        'clientgetnamefromdbid'               => ['cat' => 'Clients', 'cmd' => 'clientgetnamefromdbid cldbid=2'],
        'clientsetserverquerylogin'           => ['cat' => 'Clients', 'cmd' => 'clientsetserverquerylogin client_login_name=queryadmin'],
        'clientupdate'                        => ['cat' => 'Clients', 'cmd' => 'clientupdate client_nickname=MyNextCMS\sQuery'],
        'clientmove'                          => ['cat' => 'Clients', 'cmd' => 'clientmove clid=1 cid=1'],
        'clientkick (Channel)'                => ['cat' => 'Clients', 'cmd' => 'clientkick clid=1 reasonid=4 reasonmsg=Kanal-Kick'],
        'clientkick (Server)'                 => ['cat' => 'Clients', 'cmd' => 'clientkick clid=1 reasonid=5 reasonmsg=Server-Kick'],
        'clientpoke'                          => ['cat' => 'Clients', 'cmd' => 'clientpoke clid=1 msg=Hallo!'],
        'clientpermlist'                      => ['cat' => 'Clients', 'cmd' => 'clientpermlist cldbid=2'],
        'clientaddperm'                       => ['cat' => 'Clients', 'cmd' => 'clientaddperm cldbid=2 permsid=i_client_talk_power permvalue=50 permskip=0'],
        'clientdelperm'                       => ['cat' => 'Clients', 'cmd' => 'clientdelperm cldbid=2 permsid=i_client_talk_power'],
        'channelclientpermlist'               => ['cat' => 'Clients', 'cmd' => 'channelclientpermlist cid=1 cldbid=2'],
        'channelclientaddperm'                => ['cat' => 'Clients', 'cmd' => 'channelclientaddperm cid=1 cldbid=2 permsid=i_client_talk_power permvalue=50'],
        'channelclientdelperm'                => ['cat' => 'Clients', 'cmd' => 'channelclientdelperm cid=1 cldbid=2 permsid=i_client_talk_power'],
        'permissionlist'                      => ['cat' => 'Rechte', 'cmd' => 'permissionlist'],
        'permoverview'                        => ['cat' => 'Rechte', 'cmd' => 'permoverview cldbid=2 cid=1 permid=0'],
        'permidgetbyname'                     => ['cat' => 'Rechte', 'cmd' => 'permidgetbyname permsid=b_serverinstance_help_view'],
        'permfind'                            => ['cat' => 'Rechte', 'cmd' => 'permfind permsid=i_channel_join_power'],
        'privilegekeylist / tokenlist'        => ['cat' => 'Tokens', 'cmd' => 'tokenlist'],
        'tokenadd (Servergruppe)'             => ['cat' => 'Tokens', 'cmd' => 'tokenadd tokentype=0 tokenid1=6 tokenid2=0 tokendescription=Admin-Schlüssel'],
        'tokenadd (Kanalgruppe)'              => ['cat' => 'Tokens', 'cmd' => 'tokenadd tokentype=1 tokenid1=5 tokenid2=1 tokendescription=Channel-Admin'],
        'tokendelete'                         => ['cat' => 'Tokens', 'cmd' => 'tokendelete token=TOKEN_HIER'],
        'tokenuse'                            => ['cat' => 'Tokens', 'cmd' => 'tokenuse token=TOKEN_HIER'],
        'messagelist'                         => ['cat' => 'Nachrichten', 'cmd' => 'messagelist'],
        'messageadd'                          => ['cat' => 'Nachrichten', 'cmd' => 'messageadd cluid=UID_HIER subject=Info message=Hallo!'],
        'messageget'                          => ['cat' => 'Nachrichten', 'cmd' => 'messageget msgid=1'],
        'messageupdateflag'                   => ['cat' => 'Nachrichten', 'cmd' => 'messageupdateflag msgid=1 flag=1'],
        'messagedel'                          => ['cat' => 'Nachrichten', 'cmd' => 'messagedel msgid=1'],
        'complainlist'                        => ['cat' => 'Beschwerden', 'cmd' => 'complainlist'],
        'complainadd'                         => ['cat' => 'Beschwerden', 'cmd' => 'complainadd tcldbid=3 message=Grund'],
        'complaindel'                         => ['cat' => 'Beschwerden', 'cmd' => 'complaindel tcldbid=3 fcldbid=2'],
        'complaindelall'                      => ['cat' => 'Beschwerden', 'cmd' => 'complaindelall tcldbid=3'],
        'banlist'                             => ['cat' => 'Bans', 'cmd' => 'banlist'],
        'banclient'                           => ['cat' => 'Bans', 'cmd' => 'banclient clid=1 time=3600 banreason=Regelverstoß'],
        'banadd (IP)'                         => ['cat' => 'Bans', 'cmd' => 'banadd ip=1.2.3.4 time=3600 banreason=Spam'],
        'bandel'                              => ['cat' => 'Bans', 'cmd' => 'bandel banid=1'],
        'bandelall'                           => ['cat' => 'Bans', 'cmd' => 'bandelall'],
        'ftlist'                              => ['cat' => 'Dateien', 'cmd' => 'ftlist'],
        'ftgetfilelist'                       => ['cat' => 'Dateien', 'cmd' => 'ftgetfilelist cid=1 cpw= path=/'],
        'ftgetfileinfo'                       => ['cat' => 'Dateien', 'cmd' => 'ftgetfileinfo cid=1 cpw= name=/datei.txt'],
        'ftcreatedir'                         => ['cat' => 'Dateien', 'cmd' => 'ftcreatedir cid=1 cpw= dirname=/Ordner'],
        'ftrenamefile'                        => ['cat' => 'Dateien', 'cmd' => 'ftrenamefile cid=1 cpw= tcid=1 tcpw= oldname=/alt.txt newname=/neu.txt'],
        'ftdeletefile'                        => ['cat' => 'Dateien', 'cmd' => 'ftdeletefile cid=1 cpw= name=/datei.txt'],
        'ftstop'                              => ['cat' => 'Dateien', 'cmd' => 'ftstop serverftfid=1 delete=1'],
        'customsearch'                        => ['cat' => 'Erweitert', 'cmd' => 'customsearch ident=forum_account pattern=%Admin%'],
        'custominfo'                          => ['cat' => 'Erweitert', 'cmd' => 'custominfo cldbid=2'],
    ];

    /**
     * Erstellt/aktualisiert die Tabelle `plug_voice_servers` idempotent (SQLite & MySQL).
     */
    public static function ensureSchema(Database $db): void
    {
        if ($db->isSchemaCached('plug_ts3_viewer')) {
            return;
        }
        $p = $db->prefix();
        $driver = (string)$db->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
        $table = $p . self::TABLE_SERVERS;

        if ($driver === 'sqlite') {
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$table}` (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                service_type TEXT NOT NULL DEFAULT 'ts3',
                host TEXT NOT NULL DEFAULT '',
                port INTEGER NOT NULL DEFAULT 9987,
                query_port INTEGER NOT NULL DEFAULT 10011,
                server_uid INTEGER NOT NULL DEFAULT 1,
                invite_url TEXT NOT NULL DEFAULT '',
                guild_id TEXT NOT NULL DEFAULT '',
                description TEXT NOT NULL DEFAULT '',
                cached_json TEXT NOT NULL DEFAULT '',
                cached_at INTEGER NOT NULL DEFAULT 0,
                extra_json TEXT NOT NULL DEFAULT '',
                is_active INTEGER NOT NULL DEFAULT 1,
                sorting INTEGER NOT NULL DEFAULT 10
            )");
            $cols = [];
            foreach ($db->fetchAll("PRAGMA table_info(`{$table}`)") as $c) {
                $cols[(string)$c['name']] = true;
            }
            if (!isset($cols['server_uid'])) {
                $db->pdo()->exec("ALTER TABLE `{$table}` ADD COLUMN server_uid INTEGER NOT NULL DEFAULT 1");
            }
            if (!isset($cols['extra_json'])) {
                $db->pdo()->exec("ALTER TABLE `{$table}` ADD COLUMN extra_json TEXT NOT NULL DEFAULT ''");
            }
        } else {
            $eng = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS `{$table}` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(120) NOT NULL,
                `service_type` VARCHAR(16) NOT NULL DEFAULT 'ts3',
                `host` VARCHAR(160) NOT NULL DEFAULT '',
                `port` SMALLINT UNSIGNED NOT NULL DEFAULT 9987,
                `query_port` SMALLINT UNSIGNED NOT NULL DEFAULT 10011,
                `server_uid` INT UNSIGNED NOT NULL DEFAULT 1,
                `invite_url` VARCHAR(255) NOT NULL DEFAULT '',
                `guild_id` VARCHAR(64) NOT NULL DEFAULT '',
                `description` VARCHAR(255) NOT NULL DEFAULT '',
                `cached_json` MEDIUMTEXT NOT NULL,
                `cached_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `extra_json` MEDIUMTEXT NOT NULL,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `sorting` INT NOT NULL DEFAULT 10,
                PRIMARY KEY (`id`)
            ) {$eng};");
            $cols = [];
            foreach ($db->fetchAll("SHOW COLUMNS FROM `{$table}`") as $c) {
                $cols[(string)($c['Field'] ?? '')] = true;
            }
            if (!isset($cols['server_uid'])) {
                $db->pdo()->exec("ALTER TABLE `{$table}` ADD COLUMN `server_uid` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `query_port`");
            }
            if (!isset($cols['extra_json'])) {
                $db->pdo()->exec("ALTER TABLE `{$table}` ADD COLUMN `extra_json` MEDIUMTEXT NOT NULL AFTER `cached_at`");
            }
        }
        self::$schemaReady = true;
        $db->markSchemaChecked('plug_ts3_viewer');
    }

    /** @return array<string, mixed> */
    public static function defaultGlobalConfig(): array
    {
        return [
            'enabled'        => 1,
            'nav_mode'       => 'list',      // list | dropdown
            'nav_foldable'   => 0,
            'bot_protection' => 0,
            'ajax_interval'  => 20,
            'serverdata_url' => 'index.php?route=faq',
        ];
    }

    /** @return array<string, mixed> */
    public static function getGlobalConfig(Config $config): array
    {
        $raw = $config->get(self::CONFIG_KEY, '');
        $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : (is_array($raw) ? $raw : []);
        return array_merge(self::defaultGlobalConfig(), is_array($decoded) ? $decoded : []);
    }

    /** @param array<string, mixed> $values */
    public static function saveGlobalConfig(Config $config, Database $db, array $values): void
    {
        $clean = [
            'enabled'        => !empty($values['enabled']) ? 1 : 0,
            'nav_mode'       => ($values['nav_mode'] ?? 'list') === 'dropdown' ? 'dropdown' : 'list',
            'nav_foldable'   => !empty($values['nav_foldable']) ? 1 : 0,
            'bot_protection' => !empty($values['bot_protection']) ? 1 : 0,
            'ajax_interval'  => max(5, min(300, (int)($values['ajax_interval'] ?? 20))),
            'serverdata_url' => mb_substr(trim((string)($values['serverdata_url'] ?? 'index.php?route=faq')), 0, 200),
        ];
        $config->save($db, self::CONFIG_KEY, $clean, 'plugin_ts3');
    }

    /** @return array<string, mixed> Standard-Optionen für jeden TS3-/Discord-Server */
    public static function defaultServerExtra(): array
    {
        return [
            'show_nav'           => 1,
            'show_content'       => 1,
            'cut_nick'           => 14,
            'cut_subnick'        => 12,
            'cut_channel'        => 22,
            'cut_subchannel'     => 18,
            'content_width'      => '100%',
            'use_db_cache'       => 1,
            'cache_minutes'      => 1,
            'show_stats'         => 1,
            'stats_fields'       => [
                'virtualserver_name',
                'virtualserver_welcomemessage',
                'virtualserver_platform',
                'virtualserver_version',
                'virtualserver_clientsonline',
                'virtualserver_maxclients',
                'virtualserver_channelsonline',
                'virtualserver_flag_password',
                'virtualserver_created',
                'virtualserver_uptime',
            ],
            'nav_width'          => '100%',
            'nav_input_width'    => '120px',
            'icon_size'          => 14,
            'font_size'          => 12,
            'nav_link_content'   => 1,
            'hover_client'       => 1,
            'hover_channel'      => 1,
            'bg_content'         => '',
            'bg_nav'             => '',
            'color_channel'      => '',
            'color_subchannel'   => '',
            'color_client'       => '',
            'font_channel'       => '',
            'font_client'        => '',
            'allow_join'         => 1,
            'join_with_password' => 0,
            'server_password'    => '',
            'hidden_channels'    => [],
            'hidden_subchannels' => [],
            'hidden_nicks'       => [],
            'icon_set_content'   => 'svg-classic',
            'icon_set_nav'       => 'svg-classic',
            'min_role_content'   => 'guest',
            'min_role_nav'       => 'guest',
            'internal_note'      => '',
            'hover_info_text'    => '',
            'web_user'           => '',
            'web_password'       => '',
            'created_by_name'    => '',
            'created_at'         => 0,
            'updated_by_name'    => '',
            'updated_at'         => 0,
            'edit_count'         => 0,
        ];
    }

    /** @param array<string, mixed> $row @return array<string, mixed> */
    public static function decodeExtra(array $row): array
    {
        $raw = (string)($row['extra_json'] ?? '');
        $dec = $raw !== '' ? json_decode($raw, true) : [];
        return array_merge(self::defaultServerExtra(), is_array($dec) ? $dec : []);
    }

    /** Prüft ob der aktuelle Benutzer (oder Gast) anhand des Mindeststatus zugreifen darf. */
    public static function canViewByRole(string $minRole, ?array $user): bool
    {
        $need = self::ROLE_WEIGHTS[strtolower(trim($minRole))] ?? 0;
        if ($need <= 0) {
            return true;
        }
        if ($user === null) {
            return false;
        }
        if (!empty($user['is_main_admin'])) {
            return true;
        }
        $slug = strtolower((string)($user['role_slug'] ?? 'user'));
        $have = self::ROLE_WEIGHTS[$slug] ?? 10;
        return $have >= $need;
    }

    /** Erkennt bekannte Suchmaschinen-Bots für den optionalen Navbox-Bot-Schutz. */
    public static function isSearchBot(string $userAgent): bool
    {
        if ($userAgent === '') {
            return false;
        }
        return preg_match('/googlebot|bingbot|slurp|duckduckbot|baiduspider|yandexbot|sogou|exabot|facebot|ia_archiver|ahrefsbot|semrushbot|mj12bot|dotbot|petalbot|gptbot|claudebot|bytespider/i', $userAgent) === 1;
    }

    /** Bereinigt Hex-Farben sicher. */
    public static function sanitizeColor(string $value): string
    {
        $v = trim($value);
        if ($v === '') {
            return '';
        }
        if (preg_match('/^#?([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $v, $m) === 1) {
            return '#' . strtolower($m[1]);
        }
        return '';
    }

    /** Bereinigt CSS-Maße wie 250px oder 100%. */
    public static function sanitizeDimension(string $value, string $fallback): string
    {
        $v = trim($value);
        if (preg_match('/^\d{1,4}(px|%|rem|em)$/', $v) === 1) {
            return $v;
        }
        if (preg_match('/^\d{1,4}$/', $v) === 1) {
            return $v . 'px';
        }
        return $fallback;
    }

    /** Kürzt einen Namen sauber auf $max Zeichen mit Auslassungspunkten. */
    public static function cutText(string $text, int $max): string
    {
        if ($max <= 0 || mb_strlen($text, 'UTF-8') <= $max) {
            return $text;
        }
        return mb_substr($text, 0, max(1, $max - 1), 'UTF-8') . '…';
    }

    /** Formatiert Sekunden menschenlesbar auf Deutsch (Wochen, Tage, Stunden, Minuten). */
    public static function formatDuration(int $seconds): string
    {
        if ($seconds <= 0) {
            return '0 Sek.';
        }
        $parts = [];
        $units = [
            604800 => ['Woche', 'Wochen'],
            86400  => ['Tag', 'Tage'],
            3600   => ['Std.', 'Std.'],
            60     => ['Min.', 'Min.'],
        ];
        $rem = $seconds;
        foreach ($units as $div => [$sg, $pl]) {
            if ($rem >= $div) {
                $n = intdiv($rem, $div);
                $rem %= $div;
                $parts[] = $n . ' ' . ($n === 1 ? $sg : $pl);
            }
            if (count($parts) >= 3) {
                break;
            }
        }
        if ($parts === []) {
            $parts[] = $rem . ' Sek.';
        }
        return implode(', ', $parts);
    }

    public static function formatBytes(float $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $idx = 0;
        while ($bytes >= 1024.0 && $idx < count($units) - 1) {
            $bytes /= 1024.0;
            $idx++;
        }
        return number_format($bytes, $idx === 0 ? 0 : 1, ',', '.') . ' ' . $units[$idx];
    }

    /** Formatiert einen Wert aus virtualserver_* anhand des Feldtyps. */
    public static function formatServerInfoValue(string $key, array $serverInfo): string
    {
        $meta = self::SERVERINFO_FIELDS[$key] ?? ['fmt' => 'text'];
        $raw = $serverInfo[$key] ?? null;
        if ($raw === null || $raw === '') {
            if ($key === 'virtualserver_flag_password') {
                return 'Nein';
            }
            return '–';
        }
        return match ($meta['fmt']) {
            'bool'     => ((string)$raw === '1' || $raw === true) ? 'Ja' : 'Nein',
            'date'     => is_numeric($raw) && (int)$raw > 0 ? date('d.m.Y H:i', (int)$raw) : (string)$raw,
            'duration' => self::formatDuration((int)$raw),
            'bytes'    => self::formatBytes((float)$raw),
            'bps'      => self::formatBytes((float)$raw) . '/s',
            'ms'       => number_format((float)$raw, 1, ',', '.') . ' ms',
            'pct'      => number_format((float)$raw * 100.0, 2, ',', '.') . ' %',
            'clients'  => (string)max(0, (int)$raw - (int)($serverInfo['virtualserver_queryclientsonline'] ?? 0)),
            'int'      => number_format((int)$raw, 0, ',', '.'),
            default    => (string)$raw,
        };
    }

    // =========================================================================
    // TS3-SERVERQUERY PARSER & LIVE-CLIENT (100 % Clean-Room)
    // =========================================================================

    public static function unescapeTs3(string $v): string
    {
        return str_replace(
            ['\\s', '\\p', '\\/', '\\n', '\\r', '\\t', '\\\\'],
            [' ',   '|',   '/',   "\n",  "\r",  "\t",  '\\'],
            $v
        );
    }

    public static function escapeTs3(string $v): string
    {
        return str_replace(
            ['\\',  '/',   ' ',   '|',   "\n",  "\r",  "\t"],
            ['\\\\', '\\/', '\\s', '\\p', '\\n', '\\r', '\\t'],
            $v
        );
    }

    /**
     * Parst eine einzelne Key=Value-Zeile einer TS3-ServerQuery-Antwort.
     *
     * @return array<string, string>
     */
    public static function parseKvLine(string $line): array
    {
        $out = [];
        foreach (preg_split('/\s+/', trim($line)) ?: [] as $pair) {
            if ($pair === '') {
                continue;
            }
            if (str_contains($pair, '=')) {
                [$k, $v] = explode('=', $pair, 2);
                $out[strtolower($k)] = self::unescapeTs3($v);
            } else {
                $out[strtolower($pair)] = '';
            }
        }
        return $out;
    }

    /**
     * Parst eine durch `|` getrennte TS3-Listen-Antwort (`channellist`, `clientlist`, `servergrouplist`).
     *
     * @return list<array<string, string>>
     */
    public static function parseKvList(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return [];
        }
        $items = [];
        foreach (explode('|', $trimmed) as $chunk) {
            $kv = self::parseKvLine($chunk);
            if ($kv !== []) {
                $items[] = $kv;
            }
        }
        return $items;
    }

    /**
     * Abwärtskompatibler Parser für Test #49 (`Plugin::parseTs3ServerInfo`).
     *
     * @return array{online: bool, name: string, clients_online: int, max_clients: int, platform: string, version: string}
     */
    public static function parseTs3ServerInfo(string $raw): array
    {
        $kv = self::parseKvLine($raw);
        if (!isset($kv['virtualserver_name'])) {
            return ['online' => false, 'name' => '', 'clients_online' => 0, 'max_clients' => 0, 'platform' => '', 'version' => ''];
        }
        $total = (int)($kv['virtualserver_clientsonline'] ?? 0);
        $queries = (int)($kv['virtualserver_queryclientsonline'] ?? 0);
        return [
            'online'         => true,
            'name'           => $kv['virtualserver_name'],
            'clients_online' => max(0, $total - $queries),
            'max_clients'    => (int)($kv['virtualserver_maxclients'] ?? 0),
            'platform'       => (string)($kv['virtualserver_platform'] ?? ''),
            'version'        => (string)($kv['virtualserver_version'] ?? ''),
        ];
    }

    /**
     * Abwärtskompatibler Discord-Widget-JSON-Parser (`Plugin::parseDiscordWidgetJson`).
     *
     * @return array{online: bool, name: string, presence_count: int, invite: string, channels: list<string>, members: list<string>}
     */
    public static function parseDiscordWidgetJson(string $json): array
    {
        $data = json_decode($json, true);
        if (!is_array($data) || !isset($data['name'])) {
            return ['online' => false, 'name' => '', 'presence_count' => 0, 'invite' => '', 'channels' => [], 'members' => []];
        }
        $channels = [];
        foreach ((array)($data['channels'] ?? []) as $ch) {
            if (is_array($ch) && isset($ch['name'])) {
                $channels[] = (string)$ch['name'];
            }
        }
        $members = [];
        foreach ((array)($data['members'] ?? []) as $mb) {
            if (is_array($mb) && isset($mb['username'])) {
                $members[] = (string)$mb['username'];
            }
        }
        return [
            'online'         => true,
            'name'           => (string)$data['name'],
            'presence_count' => (int)($data['presence_count'] ?? count($members)),
            'invite'         => (string)($data['instant_invite'] ?? ''),
            'channels'       => $channels,
            'members'        => array_slice($members, 0, 40),
        ];
    }

    /**
     * Holt Live- oder gecachte Daten für einen Voice-Server (TS3 oder Discord) und aktualisiert den DB-Cache.
     *
     * @param array<string, mixed> $server
     * @return array<string, mixed>
     */
    public static function getServerSnapshot(Database $db, array $server, bool $forceRefresh = false): array
    {
        $extra = self::decodeExtra($server);
        $cachedRaw = (string)($server['cached_json'] ?? '');
        $cachedAt = (int)($server['cached_at'] ?? 0);
        $cached = $cachedRaw !== '' ? json_decode($cachedRaw, true) : null;
        if (!is_array($cached)) {
            $cached = null;
        }

        $ttl = max(1, (int)$extra['cache_minutes']) * 60;
        if (!$forceRefresh && !empty($extra['use_db_cache']) && $cached !== null && $cachedAt > 0 && (time() - $cachedAt) < $ttl) {
            $cached['cached_at'] = $cachedAt;
            return $cached;
        }

        $type = (string)($server['service_type'] ?? 'ts3');
        if ($type === 'discord') {
            $snap = self::fetchLiveDiscord((string)($server['guild_id'] ?? ''));
        } else {
            $snap = self::fetchLiveTs3(
                (string)($server['host'] ?? ''),
                (int)($server['query_port'] ?? 10011),
                (int)($server['port'] ?? 9987),
                (int)($server['server_uid'] ?? 1),
                (string)($extra['web_user'] ?? ''),
                (string)($extra['web_password'] ?? '')
            );
        }

        // Falls Live-Abfrage fehlgeschlagen, aber gültiger Cache existiert: Backoff setzen, damit nicht jeder Seitenaufruf erneut ins TCP-Timeout läuft
        if (empty($snap['online']) && $cached !== null && !empty($cached['online']) && !$forceRefresh && (time() - $cachedAt) < 300) {
            $id = (int)($server['id'] ?? 0);
            $backoffAt = max($cachedAt, time() - $ttl + 30);
            if ($id > 0 && $backoffAt > $cachedAt) {
                $db->execute(
                    'UPDATE ' . $db->table(self::TABLE_SERVERS) . ' SET cached_at = ? WHERE id = ?',
                    [$backoffAt, $id]
                );
            }
            $cached['cached_at'] = $cachedAt;
            $cached['stale'] = true;
            return $cached;
        }

        $now = time();
        $snap['cached_at'] = $now;
        $id = (int)($server['id'] ?? 0);
        if ($id > 0) {
            $db->execute(
                'UPDATE ' . $db->table(self::TABLE_SERVERS) . ' SET cached_json = ?, cached_at = ? WHERE id = ?',
                [(string)json_encode($snap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $now, $id]
            );
        }
        return $snap;
    }

    /**
     * Führt eine echte TCP-ServerQuery-Abfrage gegen einen TeamSpeak-3-Server aus.
     *
     * @return array<string, mixed>
     */
    public static function fetchLiveTs3(
        string $host,
        int $queryPort = 10011,
        int $voicePort = 9987,
        int $sid = 1,
        string $loginUser = '',
        string $loginPass = '',
        float $timeout = 2.2
    ): array {
        $host = trim($host);
        if ($host === '' || preg_match('/^[a-zA-Z0-9.\-\[\]:]+$/', $host) !== 1) {
            return ['online' => false, 'error' => 'Ungültige Server-Adresse.', 'info' => [], 'channels' => [], 'clients' => []];
        }

        $errno = 0;
        $errstr = '';
        $sock = self::openTcpSocket($host, max(1, min(65535, $queryPort)), $timeout, $errno, $errstr);
        if (!is_resource($sock)) {
            return [
                'online'   => false,
                'error'    => 'Keine Verbindung zu ' . $host . ':' . $queryPort . ($errstr !== '' ? ' (' . $errstr . ')' : ''),
                'info'     => [],
                'channels' => [],
                'clients'  => [],
            ];
        }

        stream_set_timeout($sock, 2, 500000);
        $banner = self::readGreeting($sock);
        if (!str_contains($banner, 'TS3')) {
            @fclose($sock);
            return ['online' => false, 'error' => 'Ziel ist kein TeamSpeak-3-ServerQuery-Port.', 'info' => [], 'channels' => [], 'clients' => []];
        }

        if ($loginUser !== '' && $loginPass !== '') {
            self::sendQueryCmd($sock, 'login client_login_name=' . self::escapeTs3($loginUser) . ' client_login_password=' . self::escapeTs3($loginPass));
        }

        $useRes = $sid > 0
            ? self::sendQueryCmd($sock, 'use sid=' . $sid)
            : self::sendQueryCmd($sock, 'use port=' . $voicePort);
        if (!$useRes['ok'] && $voicePort > 0) {
            $useRes = self::sendQueryCmd($sock, 'use port=' . $voicePort);
        }
        if (!$useRes['ok']) {
            @fwrite($sock, "quit\n");
            @fclose($sock);
            return ['online' => false, 'error' => 'Virtueller Server nicht wählbar: ' . $useRes['msg'], 'info' => [], 'channels' => [], 'clients' => []];
        }

        $infoRes = self::sendQueryCmd($sock, 'serverinfo');
        $chRes   = self::sendQueryCmd($sock, 'channellist -topic -flags -voice -limits -icon');
        $clRes   = self::sendQueryCmd($sock, 'clientlist -uid -away -voice -info -times -groups -country -icon');
        $sgRes   = self::sendQueryCmd($sock, 'servergrouplist');
        $cgRes   = self::sendQueryCmd($sock, 'channelgrouplist');

        @fwrite($sock, "quit\n");
        @fclose($sock);

        $info = self::parseKvLine($infoRes['data']);
        $channels = self::parseKvList($chRes['data']);
        $clientsRaw = self::parseKvList($clRes['data']);
        $clients = [];
        foreach ($clientsRaw as $cl) {
            if ((int)($cl['client_type'] ?? 0) === 1) {
                continue; // ServerQuery-Clients ausblenden
            }
            $clients[] = $cl;
        }

        $sgMap = [];
        foreach (self::parseKvList($sgRes['data']) as $sg) {
            if (isset($sg['sgid'], $sg['name'])) {
                $sgMap[(int)$sg['sgid']] = (string)$sg['name'];
            }
        }
        $cgMap = [];
        foreach (self::parseKvList($cgRes['data']) as $cg) {
            if (isset($cg['cgid'], $cg['name'])) {
                $cgMap[(int)$cg['cgid']] = (string)$cg['name'];
            }
        }

        $parsed = self::parseTs3ServerInfo($infoRes['data']);
        return [
            'online'         => $parsed['online'] || $channels !== [],
            'error'          => '',
            'name'           => $parsed['name'] !== '' ? $parsed['name'] : (string)($info['virtualserver_name'] ?? ''),
            'clients_online' => $parsed['clients_online'],
            'max_clients'    => $parsed['max_clients'],
            'platform'       => $parsed['platform'],
            'version'        => $parsed['version'],
            'channels_count' => count($channels),
            'info'           => $info,
            'channels'       => $channels,
            'clients'        => $clients,
            'server_groups'  => $sgMap,
            'channel_groups' => $cgMap,
        ];
    }

    /**
     * Führt einen einzelnen Admin-Befehl im TS3-Webinterface über ServerQuery aus (Login + use sid + command + quit).
     *
     * @return array{ok: bool, error: string, output: string}
     */
    public static function executeWebCommand(
        string $host,
        int $queryPort,
        int $sid,
        string $username,
        string $password,
        string $command,
        float $timeout = 3.0
    ): array {
        $host = trim($host);
        $cmd = trim($command);
        if ($host === '' || preg_match('/^[a-zA-Z0-9.\-\[\]:]+$/', $host) !== 1) {
            return ['ok' => false, 'error' => 'Ungültige IP / Host-Adresse.', 'output' => ''];
        }
        if ($username === '' || $password === '') {
            return ['ok' => false, 'error' => 'Bitte ServerQuery-Benutzername und Passwort angeben.', 'output' => ''];
        }

        $errno = 0;
        $errstr = '';
        $sock = self::openTcpSocket($host, max(1, min(65535, $queryPort)), $timeout, $errno, $errstr);
        if (!is_resource($sock)) {
            return ['ok' => false, 'error' => 'Keine Verbindung zu ' . $host . ':' . $queryPort . ($errstr !== '' ? ' (' . $errstr . ')' : ''), 'output' => ''];
        }
        stream_set_timeout($sock, 3, 0);
        $banner = self::readGreeting($sock);
        if (!str_contains($banner, 'TS3')) {
            @fclose($sock);
            return ['ok' => false, 'error' => 'Ziel antwortet nicht als TeamSpeak-3-ServerQuery.', 'output' => ''];
        }

        $loginRes = self::sendQueryCmd($sock, 'login client_login_name=' . self::escapeTs3($username) . ' client_login_password=' . self::escapeTs3($password));
        if (!$loginRes['ok']) {
            @fwrite($sock, "quit\n");
            @fclose($sock);
            return ['ok' => false, 'error' => 'Login fehlgeschlagen: ' . $loginRes['msg'] . ' (id=' . $loginRes['id'] . ')', 'output' => ''];
        }

        $useRes = self::sendQueryCmd($sock, 'use sid=' . max(1, $sid));
        if (!$useRes['ok']) {
            @fwrite($sock, "quit\n");
            @fclose($sock);
            return ['ok' => false, 'error' => 'Server-ID ' . $sid . ' ungültig: ' . $useRes['msg'], 'output' => ''];
        }

        if ($cmd === '') {
            @fwrite($sock, "quit\n");
            @fclose($sock);
            return ['ok' => true, 'error' => '', 'output' => 'Login erfolgreich (error id=0 msg=ok)'];
        }

        // Mehrzeilige Eingaben nacheinander sicher ausführen (Zeilenumbrüche splitten)
        $lines = preg_split('/\r?\n/', $cmd) ?: [];
        $outBuf = [];
        $allOk = true;
        $lastErr = '';
        foreach ($lines as $single) {
            $single = trim($single);
            if ($single === '' || str_starts_with($single, '#')) {
                continue;
            }
            $res = self::sendQueryCmd($sock, $single);
            $outBuf[] = '> ' . $single;
            if ($res['data'] !== '') {
                $outBuf[] = str_replace('|', "\n", $res['data']);
            }
            $outBuf[] = 'error id=' . $res['id'] . ' msg=' . $res['msg'];
            if (!$res['ok']) {
                $allOk = false;
                $lastErr = $res['msg'] . ' (id=' . $res['id'] . ')';
            }
        }

        @fwrite($sock, "quit\n");
        @fclose($sock);
        return ['ok' => $allOk, 'error' => $lastErr, 'output' => implode("\n", $outBuf)];
    }

    /**
     * Ruft serverseitig das öffentliche Discord-Widget-JSON ab (0 Client-Tracking-Iframes).
     *
     * @return array<string, mixed>
     */
    public static function fetchLiveDiscord(string $guildId): array
    {
        $gid = preg_replace('/[^0-9]/', '', trim($guildId)) ?? '';
        if ($gid === '') {
            return ['online' => false, 'error' => 'Keine Discord Guild-ID hinterlegt.', 'channels' => [], 'members' => []];
        }
        $url = 'https://discord.com/api/guilds/' . $gid . '/widget.json';
        $ctx = stream_context_create([
            'http' => [
                'method'  => 'GET',
                'timeout' => 3,
                'header'  => "User-Agent: MyNextCMS-VoiceViewer/1.1\r\nAccept: application/json\r\n",
            ],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $json = false;
        set_error_handler(static fn(): bool => true);
        try {
            $json = file_get_contents($url, false, $ctx);
        } finally {
            restore_error_handler();
        }
        if (!is_string($json) || $json === '') {
            return ['online' => false, 'error' => 'Discord Widget-JSON nicht erreichbar (Server-Widget im Discord aktiviert?).', 'channels' => [], 'members' => []];
        }
        $parsed = self::parseDiscordWidgetJson($json);
        $parsed['error'] = $parsed['online'] ? '' : 'Ungültige Discord-Widget-Antwort.';
        return $parsed;
    }

    /**
     * Öffnet eine TCP-Socket-Verbindung ohne PHP-Runtime-Warnings bei offline/ungültigem Host.
     *
     * @return resource|false
     */
    private static function openTcpSocket(string $host, int $port, float $timeout, int &$errno, string &$errstr)
    {
        set_error_handler(static fn(): bool => true);
        try {
            return stream_socket_client(
                'tcp://' . $host . ':' . $port,
                $errno,
                $errstr,
                $timeout,
                STREAM_CLIENT_CONNECT
            );
        } finally {
            restore_error_handler();
        }
    }

    /** @param resource $sock */
    private static function readGreeting($sock): string
    {
        $buf = '';
        for ($i = 0; $i < 4; $i++) {
            $line = @fgets($sock, 4096);
            if ($line === false) {
                break;
            }
            $buf .= $line;
            if (str_contains($buf, 'Welcome to the TeamSpeak 3')) {
                break;
            }
        }
        return $buf;
    }

    /**
     * @param resource $sock
     * @return array{ok: bool, id: int, msg: string, data: string}
     */
    private static function sendQueryCmd($sock, string $cmd): array
    {
        @fwrite($sock, $cmd . "\n");
        $dataLines = [];
        $errId = -1;
        $errMsg = 'Timeout';
        $guard = 0;

        while (!feof($sock) && $guard < 4000) {
            $guard++;
            $line = @fgets($sock, 65536);
            if ($line === false) {
                break;
            }
            $trim = trim($line);
            if (str_starts_with($trim, 'error ')) {
                $kv = self::parseKvLine(substr($trim, 6));
                $errId = (int)($kv['id'] ?? -1);
                $errMsg = (string)($kv['msg'] ?? 'unknown');
                break;
            }
            if ($trim !== '') {
                $dataLines[] = $trim;
            }
        }

        return [
            'ok'   => $errId === 0,
            'id'   => $errId,
            'msg'  => $errMsg,
            'data' => implode("\n", $dataLines),
        ];
    }

    // =========================================================================
    // HIERARCHISCHER BAUM + RENDERING-HELFER
    // =========================================================================

    /**
     * Baut einen verschachtelten Kanal-/Client-Baum inkl. Ausblendungen (`hidden_channels`, `hidden_subchannels`, `hidden_nicks`).
     *
     * @param list<array<string, string>> $channels
     * @param list<array<string, string>> $clients
     * @param array<string, mixed> $extra
     * @return list<array<string, mixed>>
     */
    public static function buildChannelTree(array $channels, array $clients, array $extra): array
    {
        $hiddenCh  = array_map('intval', (array)($extra['hidden_channels'] ?? []));
        $hiddenSub = array_map('intval', (array)($extra['hidden_subchannels'] ?? []));
        $hiddenNicks = [];
        foreach ((array)($extra['hidden_nicks'] ?? []) as $n) {
            $n = trim((string)$n);
            if ($n !== '') {
                $hiddenNicks[mb_strtolower($n, 'UTF-8')] = true;
            }
        }

        $clientsByCid = [];
        foreach ($clients as $cl) {
            $nick = (string)($cl['client_nickname'] ?? '');
            if ($nick === '' || isset($hiddenNicks[mb_strtolower($nick, 'UTF-8')])) {
                continue;
            }
            $cid = (int)($cl['cid'] ?? 0);
            $clientsByCid[$cid][] = $cl;
        }

        $byParent = [];
        foreach ($channels as $ch) {
            $cid = (int)($ch['cid'] ?? 0);
            $pid = (int)($ch['pid'] ?? 0);
            if ($pid === 0 && in_array($cid, $hiddenCh, true)) {
                continue;
            }
            if ($pid > 0 && in_array($cid, $hiddenSub, true)) {
                continue;
            }
            $byParent[$pid][] = $ch;
        }

        $build = static function (int $pid, int $depth) use (&$build, &$byParent, &$clientsByCid): array {
            $nodes = [];
            foreach ($byParent[$pid] ?? [] as $ch) {
                $cid = (int)($ch['cid'] ?? 0);
                $children = $depth < 6 ? $build($cid, $depth + 1) : [];
                $chClients = $clientsByCid[$cid] ?? [];
                $subClientCount = count($chClients);
                foreach ($children as $child) {
                    $subClientCount += (int)$child['total_clients'];
                }
                $nodes[] = [
                    'channel'       => $ch,
                    'depth'         => $depth,
                    'clients'       => $chClients,
                    'children'      => $children,
                    'total_clients' => $subClientCount,
                ];
            }
            return $nodes;
        };

        return $build(0, 0);
    }

    /** Codec-Bezeichnung nach TS3-Protokoll. */
    public static function codecLabel(int $codec): string
    {
        return match ($codec) {
            0 => 'Speex Schmalband (8 kHz)',
            1 => 'Speex Breitband (16 kHz)',
            2 => 'Speex Ultra-Breitband (32 kHz)',
            3 => 'CELT Mono (48 kHz)',
            4 => 'Opus Voice (48 kHz)',
            5 => 'Opus Music (48 kHz)',
            default => 'Unbekannt (' . $codec . ')',
        };
    }

    /** Erzeugt eine sichere `ts3server://`-Join-URL. */
    public static function buildJoinUrl(
        string $host,
        int $port,
        ?int $cid = null,
        string $nickname = '',
        string $serverPw = '',
        string $channelPw = '',
        string $token = ''
    ): string {
        $params = ['port=' . max(1, min(65535, $port))];
        if ($cid !== null && $cid > 0) {
            $params[] = 'cid=' . $cid;
        }
        if ($nickname !== '') {
            $params[] = 'nickname=' . rawurlencode($nickname);
        }
        if ($serverPw !== '') {
            $params[] = 'password=' . rawurlencode($serverPw);
        }
        if ($channelPw !== '') {
            $params[] = 'channelpassword=' . rawurlencode($channelPw);
        }
        if ($token !== '') {
            $params[] = 'token=' . rawurlencode($token);
        }
        return 'ts3server://' . rawurlencode($host) . '?' . implode('&', $params);
    }

    // =========================================================================
    // 100 % EIGENSTÄNDIGE CLEAN-ROOM TS3-SVG-ICONS (klassischer TS3-Stil, 0 fremde PNGs!)
    // =========================================================================

    public static function ts3Icon(string $type, int $size = 15, string $title = ''): string
    {
        $s = max(11, min(32, $size));
        $t = $title !== '' ? '<title>' . Security::escape($title) . '</title>' : '';
        $body = match ($type) {
            // Klassischer TS3-Server-Würfel / Host-Icon
            'server' => '<rect x="1.5" y="2" width="13" height="12" rx="2.2" fill="#22a559" stroke="#14532d" stroke-width="1"/><rect x="3.5" y="4" width="9" height="3.2" rx="0.8" fill="#ecfdf5"/><circle cx="5.2" cy="5.6" r="0.85" fill="#16a34a"/><rect x="3.5" y="8.8" width="9" height="3.2" rx="0.8" fill="#bbf7d0"/><circle cx="5.2" cy="10.4" r="0.85" fill="#15803d"/>',
            // Klassische TS3-Channel-Quadrate (Grün offen, Abonniert mit Haken, Gelb Passwort, Rot voll)
            'channel_green' => '<rect x="1.8" y="2.2" width="12.4" height="10.2" rx="2.2" fill="#22c55e" stroke="#15803d" stroke-width="1.1"/><path d="M4.2 12.2L3.5 14.6L6.6 12.2Z" fill="#22c55e" stroke="#15803d" stroke-width="0.9" stroke-linejoin="round"/><rect x="4.2" y="4.5" width="7.6" height="5.4" rx="1" fill="#f0fdf4"/><path d="M5.5 7.2h5" stroke="#16a34a" stroke-width="1.2" stroke-linecap="round"/>',
            'channel_green_sub' => '<rect x="1.8" y="2.2" width="12.4" height="10.2" rx="2.2" fill="#16a34a" stroke="#14532d" stroke-width="1.1"/><path d="M4.2 12.2L3.5 14.6L6.6 12.2Z" fill="#16a34a" stroke="#14532d" stroke-width="0.9" stroke-linejoin="round"/><path d="M5 7.4l2 2 4-4.2" fill="none" stroke="#ffffff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>',
            'channel_yellow' => '<rect x="1.8" y="2.2" width="12.4" height="10.2" rx="2.2" fill="#eab308" stroke="#a16207" stroke-width="1.1"/><path d="M4.2 12.2L3.5 14.6L6.6 12.2Z" fill="#eab308" stroke="#a16207" stroke-width="0.9" stroke-linejoin="round"/><rect x="5.4" y="6.2" width="5.2" height="3.8" rx="0.8" fill="#ffffff"/><path d="M6.6 6.2V5a1.4 1.4 0 0 1 2.8 0v1.2" fill="none" stroke="#ffffff" stroke-width="1.2"/>',
            'channel_red' => '<rect x="1.8" y="2.2" width="12.4" height="10.2" rx="2.2" fill="#ef4444" stroke="#b91c1c" stroke-width="1.1"/><path d="M4.2 12.2L3.5 14.6L6.6 12.2Z" fill="#ef4444" stroke="#b91c1c" stroke-width="0.9" stroke-linejoin="round"/><path d="M5.5 5l5 4.8M10.5 5l-5 4.8" stroke="#ffffff" stroke-width="1.6" stroke-linecap="round"/>',
            // Klassisches grünes TS3-Home-Haus (Standard-Channel)
            'home' => '<path d="M2 7.8L8 2.4L14 7.8v6h-4v-3.6H6v3.6H2z" fill="#22c55e" stroke="#15803d" stroke-width="1" stroke-linejoin="round"/><path d="M1.2 8.1L8 2l6.8 6.1" fill="none" stroke="#14532d" stroke-width="1.3" stroke-linecap="round"/>',
            'moderated' => '<rect x="1.6" y="1.6" width="12.8" height="12.8" rx="3" fill="#0ea5e9" stroke="#0369a1" stroke-width="1"/><text x="8" y="11.3" text-anchor="middle" font-size="9" font-weight="800" fill="#fff" font-family="Arial,sans-serif">M</text>',
            'music' => '<circle cx="5" cy="12" r="2.2" fill="#9333ea"/><circle cx="11.5" cy="10.5" r="2.2" fill="#9333ea"/><path d="M6.8 12V4.3l6.2-1.5v7.5" fill="none" stroke="#7e22ce" stroke-width="1.5" stroke-linecap="round"/>',
            // Klassische TS3-Client-Glanzkugeln & Status-Icons
            'client_speaking' => '<circle cx="8" cy="8" r="5.9" fill="#38bdf8" stroke="#0284c7" stroke-width="1.1"/><circle cx="6.2" cy="5.8" r="2.1" fill="#e0f2fe"/>',
            'client_on' => '<circle cx="8" cy="8" r="5.9" fill="#2563eb" stroke="#1e3a8a" stroke-width="1.1"/><circle cx="6.2" cy="5.8" r="2" fill="#93c5fd"/>',
            'client_priority' => '<circle cx="8" cy="8" r="5.9" fill="#ef4444" stroke="#991b1b" stroke-width="1.1"/><circle cx="6.2" cy="5.8" r="2" fill="#fecaca"/>',
            'client_commander' => '<circle cx="8" cy="8" r="5.9" fill="#f59e0b" stroke="#b45309" stroke-width="1.1"/><circle cx="6.2" cy="5.8" r="2" fill="#fef3c7"/>',
            'client_commander_on' => '<circle cx="8" cy="8" r="6" fill="#fbbf24" stroke="#b45309" stroke-width="1.2"/><circle cx="8" cy="8" r="2.6" fill="#ffffff"/>',
            'client_away' => '<circle cx="8" cy="8" r="5.8" fill="#fb923c" stroke="#c2410c" stroke-width="1.1"/><path d="M8 4.6V8l2.5 1.5" fill="none" stroke="#ffffff" stroke-width="1.5" stroke-linecap="round"/>',
            'client_mic_muted' => '<rect x="5.8" y="2.2" width="4.4" height="6.8" rx="2.2" fill="#64748b" stroke="#334155" stroke-width="0.8"/><path d="M4 7.5a4 4 0 0 0 8 0M8 11.5V14" fill="none" stroke="#475569" stroke-width="1.3"/><path d="M2.2 2.2l11.6 11.6" stroke="#dc2626" stroke-width="1.9" stroke-linecap="round"/>',
            'client_head_muted' => '<path d="M3 8.8a5 5 0 0 1 10 0" fill="none" stroke="#475569" stroke-width="1.6"/><rect x="1.8" y="8.4" width="3" height="4.8" rx="1" fill="#64748b"/><rect x="11.2" y="8.4" width="3" height="4.8" rx="1" fill="#64748b"/><path d="M2.2 2.2l11.6 11.6" stroke="#dc2626" stroke-width="1.9" stroke-linecap="round"/>',
            'client_recording' => '<circle cx="8" cy="8" r="5.5" fill="#dc2626" stroke="#991b1b" stroke-width="1.1"/><circle cx="8" cy="8" r="2.2" fill="#fecaca"/>',
            // Klassische TS3-Gruppen-Wappen (Schild-Icons)
            'grp_sq' => '<path d="M8 1.4L2.4 3.6v4.6c0 3.4 2.3 5.7 5.6 6.5 3.3-.8 5.6-3.1 5.6-6.5V3.6z" fill="#b91c1c" stroke="#7f1d1d" stroke-width="0.9"/><text x="8" y="10.7" text-anchor="middle" font-size="7.2" font-weight="800" fill="#fff" font-family="Arial,sans-serif">Q</text>',
            'grp_sa' => '<path d="M8 1.4L2.4 3.6v4.6c0 3.4 2.3 5.7 5.6 6.5 3.3-.8 5.6-3.1 5.6-6.5V3.6z" fill="#dc2626" stroke="#991b1b" stroke-width="0.9"/><text x="8" y="10.8" text-anchor="middle" font-size="8" font-weight="800" fill="#fff" font-family="Arial,sans-serif">S</text>',
            'grp_ca' => '<path d="M8 1.4L2.4 3.6v4.6c0 3.4 2.3 5.7 5.6 6.5 3.3-.8 5.6-3.1 5.6-6.5V3.6z" fill="#2563eb" stroke="#1e3a8a" stroke-width="0.9"/><text x="8" y="10.8" text-anchor="middle" font-size="8" font-weight="800" fill="#fff" font-family="Arial,sans-serif">C</text>',
            'grp_guest' => '<path d="M8 1.4L2.4 3.6v4.6c0 3.4 2.3 5.7 5.6 6.5 3.3-.8 5.6-3.1 5.6-6.5V3.6z" fill="#64748b" stroke="#334155" stroke-width="0.9"/><text x="8" y="10.8" text-anchor="middle" font-size="8" font-weight="800" fill="#fff" font-family="Arial,sans-serif">G</text>',
            'grp_op' => '<path d="M8 1.4L2.4 3.6v4.6c0 3.4 2.3 5.7 5.6 6.5 3.3-.8 5.6-3.1 5.6-6.5V3.6z" fill="#16a34a" stroke="#14532d" stroke-width="0.9"/><text x="8" y="10.8" text-anchor="middle" font-size="8" font-weight="800" fill="#fff" font-family="Arial,sans-serif">O</text>',
            'grp_vo' => '<path d="M8 1.4L2.4 3.6v4.6c0 3.4 2.3 5.7 5.6 6.5 3.3-.8 5.6-3.1 5.6-6.5V3.6z" fill="#0284c7" stroke="#075985" stroke-width="0.9"/><text x="8" y="10.8" text-anchor="middle" font-size="8" font-weight="800" fill="#fff" font-family="Arial,sans-serif">V</text>',
            'web_terminal' => '<rect x="1.5" y="2.5" width="13" height="11" rx="2.2" fill="#16a34a" stroke="#14532d" stroke-width="1.1"/><path d="M4.5 6.2l2.2 1.8-2.2 1.8M8 9.8h3.5" stroke="#fff" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
            // Serverinfo-Icons rechts (1:1 stilistisch an Screenshot 08-15-05 angelehnt)
            'si_name' => '<path d="M2 7.8L8 2.4L14 7.8v6h-4v-3.6H6v3.6H2z" fill="#475569" stroke="#1e293b" stroke-width="0.9"/>',
            'si_welcome' => '<rect x="1.8" y="2.5" width="12.4" height="9.4" rx="2" fill="#e0f2fe" stroke="#0284c7" stroke-width="1"/><path d="M4.5 6h7M4.5 8.6h4.5" stroke="#0369a1" stroke-width="1.2" stroke-linecap="round"/>',
            'si_os' => '<ellipse cx="8" cy="9.4" rx="4.4" ry="4.8" fill="#1e293b"/><ellipse cx="8" cy="10.2" rx="2.7" ry="3.2" fill="#ffffff"/><circle cx="6.7" cy="6.2" r="0.8" fill="#ffffff"/><circle cx="9.3" cy="6.2" r="0.8" fill="#ffffff"/><polygon points="8,7 6.8,8.3 9.2,8.3" fill="#f59e0b"/>',
            'si_version' => '<rect x="1.5" y="2" width="13" height="5" rx="1.2" fill="#64748b"/><rect x="1.5" y="9" width="13" height="5" rx="1.2" fill="#475569"/><circle cx="4" cy="4.5" r="1" fill="#4ade80"/><circle cx="4" cy="11.5" r="1" fill="#4ade80"/>',
            'si_users' => '<circle cx="8" cy="8" r="6" fill="#2563eb" stroke="#1e3a8a" stroke-width="1"/><circle cx="8" cy="6" r="2.1" fill="#ffffff"/><path d="M4.4 12.2c.4-1.8 1.6-2.7 3.6-2.7s3.2.9 3.6 2.7z" fill="#dbeafe"/>',
            'si_channels' => '<rect x="1.8" y="2.2" width="12.4" height="10.2" rx="2.2" fill="#22c55e" stroke="#15803d" stroke-width="1"/><rect x="4.2" y="4.5" width="7.6" height="5.4" rx="1" fill="#f0fdf4"/>',
            'si_password' => '<rect x="3.2" y="6.8" width="9.6" height="7.2" rx="1.4" fill="#f59e0b" stroke="#b45309" stroke-width="1"/><path d="M5.2 6.8V4.8a2.8 2.8 0 0 1 5.6 0v2" fill="none" stroke="#64748b" stroke-width="1.6"/>',
            'si_ip' => '<circle cx="8" cy="8" r="6" fill="#0ea5e9" stroke="#0369a1" stroke-width="1"/><path d="M2.5 8h11M8 2.5a9 9 0 0 1 0 11M8 2.5a9 9 0 0 0 0 11" fill="none" stroke="#e0f2fe" stroke-width="0.9"/>',
            'si_created' => '<rect x="2.2" y="3" width="11.6" height="10.8" rx="1.5" fill="#ffffff" stroke="#475569" stroke-width="1"/><rect x="2.2" y="3" width="11.6" height="3.2" fill="#16a34a"/><circle cx="8" cy="9.8" r="2.2" fill="#e2e8f0" stroke="#475569" stroke-width="0.9"/>',
            'si_uptime' => '<path d="M12.5 6.5A5 5 0 1 0 12 10.5" fill="none" stroke="#16a34a" stroke-width="1.8" stroke-linecap="round"/><polygon points="13.5,3.5 13.8,7.4 10.2,6.4" fill="#16a34a"/>',
            'si_traffic' => '<path d="M5 12.5V3.5m0 0L2.5 6M5 3.5L7.5 6" fill="none" stroke="#16a34a" stroke-width="1.5" stroke-linecap="round"/><path d="M11 3.5v9m0 0l-2.5-2.5M11 12.5l2.5-2.5" fill="none" stroke="#2563eb" stroke-width="1.5" stroke-linecap="round"/>',
            'si_status' => '<circle cx="8" cy="8" r="5.6" fill="#22c55e" stroke="#15803d" stroke-width="1.1"/><path d="M5.4 8.2l1.8 1.9 3.6-3.9" fill="none" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>',
            'si_security' => '<path d="M8 1.8L2.8 4v4.1c0 3.4 2.2 5.6 5.2 6.3 3-.7 5.2-2.9 5.2-6.3V4z" fill="#facc15" stroke="#b45309" stroke-width="1"/>',
            default => '<circle cx="8" cy="8" r="6" fill="#e2f3e8" stroke="#1f6e38" stroke-width="1.1"/><text x="8" y="11.2" text-anchor="middle" font-size="9" font-weight="800" fill="#144d26" font-family="Arial,sans-serif">i</text>',
        };
        return '<svg class="mnc-ts3-ico" xmlns="http://www.w3.org/2000/svg" width="' . $s . '" height="' . $s . '" viewBox="0 0 16 16" aria-hidden="true">' . $t . $body . '</svg>';
    }

    /** Wählt das passende Client-Status-SVG anhand der TS3-Client-Flags. */
    public static function clientStatusIcon(array $cl, int $size = 14): string
    {
        if (!empty($cl['client_is_recording'])) {
            return self::ts3Icon('client_recording', $size, 'Nimmt auf');
        }
        if (!empty($cl['client_away'])) {
            return self::ts3Icon('client_away', $size, 'Abwesend (Away)');
        }
        if (isset($cl['client_output_hardware']) && (int)$cl['client_output_hardware'] === 0) {
            return self::ts3Icon('client_head_muted', $size, 'Sound deaktiviert');
        }
        if (!empty($cl['client_output_muted'])) {
            return self::ts3Icon('client_head_muted', $size, 'Sound aus');
        }
        if (isset($cl['client_input_hardware']) && (int)$cl['client_input_hardware'] === 0) {
            return self::ts3Icon('client_mic_muted', $size, 'Mikrofon deaktiviert');
        }
        if (!empty($cl['client_input_muted'])) {
            return self::ts3Icon('client_mic_muted', $size, 'Mikrofon aus');
        }
        if (!empty($cl['client_is_priority_speaker'])) {
            return self::ts3Icon('client_priority', $size, 'Gesprächsleiter');
        }
        if (!empty($cl['client_is_channel_commander'])) {
            return !empty($cl['client_flag_talking'])
                ? self::ts3Icon('client_commander_on', $size, 'Channel Commander spricht')
                : self::ts3Icon('client_commander', $size, 'Channel Commander');
        }
        if (!empty($cl['client_flag_talking'])) {
            return self::ts3Icon('client_speaking', $size, 'User redet');
        }
        return self::ts3Icon('client_on', $size, 'User redet nicht');
    }

    /** Wählt das passende Channel-Icon (Grün offen, Gelb Passwort, Rot voll/gesperrt). */
    public static function channelStatusIcon(array $ch, int $size = 15): string
    {
        $max = (int)($ch['channel_maxclients'] ?? -1);
        $cur = (int)($ch['total_clients'] ?? 0);
        if ($max >= 0 && $cur >= $max) {
            return self::ts3Icon('channel_red', $size, 'Channel ist voll');
        }
        if (!empty($ch['channel_flag_password'])) {
            return self::ts3Icon('channel_yellow', $size, 'Passwortgeschützt');
        }
        return self::ts3Icon('channel_green', $size, 'Normaler Channel');
    }

    /** Rendert klassische TS3-Gruppen-Wappen (S, C, O, V, Q) & die zentrale CMS-SVG-Länderflagge für einen Client. */
    public static function clientBadgesHtml(array $cl, array $serverGroups = [], array $channelGroups = []): string
    {
        $out = '';
        $sgIds = array_filter(array_map('intval', explode(',', (string)($cl['client_servergroups'] ?? ''))));
        foreach ($sgIds as $gid) {
            $gName = strtolower((string)($serverGroups[$gid] ?? ''));
            if (str_contains($gName, 'query')) {
                $out .= self::ts3Icon('grp_sq', 14, (string)($serverGroups[$gid] ?? 'Server Query Admin'));
            } elseif (str_contains($gName, 'admin') || $gid === 6) {
                $out .= self::ts3Icon('grp_sa', 14, (string)($serverGroups[$gid] ?? 'Server Admin'));
            }
        }
        $cgId = (int)($cl['client_channel_group_id'] ?? 0);
        if ($cgId > 0) {
            $cgName = strtolower((string)($channelGroups[$cgId] ?? ''));
            if (str_contains($cgName, 'admin') || $cgId === 5) {
                $out .= self::ts3Icon('grp_ca', 14, (string)($channelGroups[$cgId] ?? 'Channel Admin'));
            } elseif (str_contains($cgName, 'operator') || $cgId === 6) {
                $out .= self::ts3Icon('grp_op', 14, (string)($channelGroups[$cgId] ?? 'Operator'));
            } elseif (str_contains($cgName, 'voice') || $cgId === 7) {
                $out .= self::ts3Icon('grp_vo', 14, (string)($channelGroups[$cgId] ?? 'Voice'));
            }
        }
        $country = strtoupper(trim((string)($cl['client_country'] ?? '')));
        if ($country !== '' && strlen($country) === 2) {
            $out .= '<span class="mnc-ts3-flag">' . Flags::svg($country, 16) . '</span>';
        }
        return $out;
    }
}
