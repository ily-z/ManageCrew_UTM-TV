add menu in sidebar: Liputan
sub menu:
- tambah liputan
	input str: nama acara
	input date: tanggal acara
	input str: tempat acara
	input time: tanggal acara
- liputan
	list of liputan
	button tugaskan anggota
		popped out modal with form
		the forms is 
		-Reporter
		-Campers
		-Admin
		-Desain
		-Editor

add menu: agenda
	- tambah acara
		input str: nama acara
		input date: tanggal acara
		input str: tempat acara
		input time: tanggal acara
	- daftar acara
		list of acara
		
