' Tillix POS — Silent Launcher
' Starts the POS server and app window without showing a console
Set WshShell = CreateObject("WScript.Shell")
WshShell.Run Chr(34) & CreateObject("Scripting.FileSystemObject").GetParentFolderName(WScript.ScriptFullName) & "\launcher.bat" & Chr(34), 0, False
