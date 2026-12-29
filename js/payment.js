function validatePayment(form) {
	if (
		form.customer_name.value.trim() === ""
		|| form.email.value.trim() === ""
		|| form.phone.value.trim() === ""
		|| form.address.value.trim() === ""
		|| form.payment_method.value === ""
	) {
		alert("Please complete all checkout fields");
		return false;
	}

	return true;
}