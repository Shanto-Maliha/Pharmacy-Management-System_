function validate(form) {
	const username = form.username.value;
	const password = form.password.value;

	let flag = true;

	if (username === "") {
		alert("Please enter your username");
		flag = false;
	}

	if (password === "") {
		alert("Please fill up the password properly");
		flag = false;
	}

	return flag;
}