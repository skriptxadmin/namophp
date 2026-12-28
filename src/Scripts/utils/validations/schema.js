export const ValidationSchema = {
  login: {
    mobile: {
      rules: {
        required: true,
      },
      messages: {
        required: "Mobile is required",
      },
    },
    password: {
      rules: {
        required: true,
      },
      messages: {
        required: "Password is required",
      },
    },
  },
};
