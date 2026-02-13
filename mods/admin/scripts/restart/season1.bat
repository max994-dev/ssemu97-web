taskkill /f /im "Gameserver.exe"
start /min /D D:\MuServer\GameServer GameServer.exe 127.0.0.1 55970 127.0.0.1 55960 55901
start /min /D D:\MuServer\GameServer_CS GameServer.exe 127.0.0.1 55970 127.0.0.1 55960 55903